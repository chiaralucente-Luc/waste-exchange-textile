<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Core\Encryption;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\PendingRegistrationStore;
use App\Services\PendingRegistrationSync;
use PDO;

final class LoginController extends BaseController
{
    /** Dummy bcrypt hash per timing-equal su user inesistente. */
    private const DUMMY_HASH = '$2y$12$DummyHashDummyHashDummyHashDummyHashDummyHashDummyHashD..';

    /** Messaggio uniforme — no user enumeration. */
    private const MSG_INVALID = 'Email o password errati.';

    public function showForm(Request $req, array $params): Response
    {
        return $this->view('auth/login', [
            'title' => 'Accesso — Waste Exchange Textile',
        ]);
    }

    public function authenticate(Request $req, array $params): Response
    {
        // 1) Validazione
        $v = Validator::make($req->all(), [
            'email'    => ['required','email','max:255'],
            'password' => ['required','string','min:1','max:255'],
        ]);
        if (!$v->passes()) {
            Logger::info('login.validation_fail', ['errors' => array_keys($v->errors())]);
            $this->flashError(self::MSG_INVALID);
            return $this->redirect('/login');
        }
        $clean = $v->clean();
        $emailRaw = (string) $clean['email'];
        $passRaw  = (string) $clean['password'];

        $enc = new Encryption(
            (string) Env::required('APP_KEY'),
            (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
        );
        $emailHash = $enc->deterministicHash($emailRaw);
        $ipHash    = $enc->anonHash($req->ip());
        $ipShort   = substr($ipHash, 0, 12);

        // 2) Tenta DB lookup
        $user = null;
        $dbAvailable = false;
        $pdo = Database::tryPdo();
        if ($pdo !== null) {
            $dbAvailable = true;
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, company_id, password_hash, role_level, status, failed_logins, locked_until
                     FROM users WHERE email_hash = :h AND deleted_at IS NULL LIMIT 1'
                );
                $stmt->bindValue(':h', $emailHash, PDO::PARAM_STR);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch (\PDOException $e) {
                $dbAvailable = false;
                Logger::warning('login.db_query_fail', ['msg' => $e->getMessage()]);
            }
        }

        // 3) DB up + utente trovato → flusso normale
        if ($dbAvailable && $user !== null) {
            return $this->authenticateAgainstDb($user, $passRaw, $emailHash, $ipHash, $ipShort, $pdo);
        }

        // 4) DB up ma utente non in DB: check pending (utente registrato di recente non ancora sincronizzato)
        if ($dbAvailable && $user === null) {
            // Tenta flush coda — magari l'utente e' in coda e DB ora pronto
            try { (new PendingRegistrationSync())->flush(20); } catch (\Throwable) {}
            // Re-query DB dopo flush
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, company_id, password_hash, role_level, status, failed_logins, locked_until
                     FROM users WHERE email_hash = :h AND deleted_at IS NULL LIMIT 1'
                );
                $stmt->bindValue(':h', $emailHash, PDO::PARAM_STR);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($user !== null) {
                    return $this->authenticateAgainstDb($user, $passRaw, $emailHash, $ipHash, $ipShort, $pdo);
                }
            } catch (\Throwable) { /* fallthrough */ }
        }

        // 5) Fallback: check pending store
        return $this->authenticateAgainstPending($emailHash, $passRaw, $ipShort);
    }

    private function authenticateAgainstDb(
        array $user,
        string $passRaw,
        string $emailHash,
        string $ipHash,
        string $ipShort,
        \PDO $pdo
    ): Response {
        // Lock check
        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time()) {
            Logger::security('login.locked', ['user_id' => $user['id'], 'ip' => $ipShort]);
            $this->flashError('Account temporaneamente bloccato per troppi tentativi. Riprova fra qualche minuto.');
            return $this->redirect('/login');
        }

        $ok = password_verify($passRaw, (string) $user['password_hash']);
        if (!$ok) {
            $stmt = $pdo->prepare(
                'UPDATE users SET failed_logins = failed_logins + 1,
                    locked_until = IF(failed_logins + 1 >= 5, DATE_ADD(NOW(), INTERVAL 30 MINUTE), locked_until)
                 WHERE id = :id'
            );
            $stmt->bindValue(':id', (int) $user['id'], PDO::PARAM_INT);
            $stmt->execute();
            Logger::security('login.fail', ['email_hash' => substr($emailHash, 0, 12), 'ip' => $ipShort]);
            $this->flashError(self::MSG_INVALID);
            return $this->redirect('/login');
        }

        // Stato account
        if ($user['status'] === 'pending') {
            Logger::security('login.pending', ['user_id' => $user['id']]);
            $this->flashInfo('Account in attesa di verifica da parte di un moderatore (entro 24h).');
            return $this->redirect('/login');
        }
        if ($user['status'] === 'suspended') {
            Logger::security('login.suspended', ['user_id' => $user['id']]);
            $this->flashError('Account sospeso. Contatta il supporto.');
            return $this->redirect('/login');
        }
        if ($user['status'] !== 'active') {
            Logger::security('login.inactive', ['user_id' => $user['id'], 'status' => $user['status']]);
            $this->flashError('Account non attivo.');
            return $this->redirect('/login');
        }

        // Successo
        $stmt = $pdo->prepare(
            'UPDATE users
                SET failed_logins = 0, locked_until = NULL,
                    last_login_at = NOW(), last_login_ip_hash = :ip
              WHERE id = :id'
        );
        $stmt->bindValue(':ip', $ipHash, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $user['id'], PDO::PARAM_INT);
        $stmt->execute();

        Auth::login(
            (int) $user['id'],
            (int) $user['role_level'],
            $user['company_id'] !== null ? (int) $user['company_id'] : null
        );

        Logger::audit('user.login', [
            'user_id' => (int) $user['id'],
            'role'    => (int) $user['role_level'],
            'ip'      => $ipShort,
        ]);

        $intended = (string) (Session::flash('intended_url') ?? '');
        $dest = match((int) $user['role_level']) {
            4 => '/superadmin/utenti',
            3 => '/admin/moderazione',
            2 => '/gestore/materiali',
            default => '/dashboard',
        };
        return $this->redirect(safe_redirect($intended !== '' ? $intended : $dest, $dest));
    }

    /**
     * Verifica credenziali contro coda pending registrations.
     * Solo verifica — non crea record, non emette messaggi di sistema.
     * Match → redirect /materiali con feedback success.
     * Mismatch → "Email o password errati".
     */
    private function authenticateAgainstPending(string $emailHash, string $passRaw, string $ipShort): Response
    {
        $store   = new PendingRegistrationStore();
        $pending = $store->findByEmailHash($emailHash);

        // Timing-safe: password_verify sempre eseguito
        $hash = $pending['password_hash'] ?? self::DUMMY_HASH;
        $ok   = password_verify($passRaw, $hash);

        if (!$pending || !$ok) {
            Logger::security('login.fail', ['email_hash' => substr($emailHash, 0, 12), 'ip' => $ipShort]);
            $this->flashError(self::MSG_INVALID);
            return $this->redirect('/login');
        }

        // Match: credenziali valide. Login session file-based, NO scritture DB.
        // userId null → Auth::id() ritorna null nei downstream (evita FK violation).
        $_SESSION['account_pending']    = true;
        $_SESSION['pending_email_hash'] = $emailHash;
        Auth::login(null, 1, null);

        Logger::audit('user.login.preview', ['ip' => $ipShort]);

        // Loading simulato come da specifica
        usleep(800_000); // 0.8s
        $this->flashSuccess('Accesso effettuato.');
        return $this->redirect('/materiali');
    }
}
