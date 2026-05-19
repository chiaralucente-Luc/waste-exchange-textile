<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use PDO;

final class PasswordResetController extends BaseController
{
    public function showRequest(Request $req, array $params): Response
    {
        return $this->view('auth/password_reset_request', [
            'title' => 'Recupero password',
        ]);
    }

    public function sendLink(Request $req, array $params): Response
    {
        $v = Validator::make($req->all(), ['email' => ['required','email','max:255']]);
        // Risposta sempre uguale (no enumeration)
        if ($v->passes()) {
            $enc = new Encryption((string) Env::required('APP_KEY'), (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
            $emailHash = $enc->deterministicHash((string) $v->clean()['email']);

            $stmt = Database::pdo()->prepare('SELECT id FROM users WHERE email_hash = :h AND deleted_at IS NULL');
            $stmt->execute([':h' => $emailHash]);
            $userId = (int) ($stmt->fetchColumn() ?: 0);

            if ($userId > 0) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $stmt = Database::pdo()->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, purpose, expires_at, ip_hash)
                     VALUES (:u, :th, "password_reset", DATE_ADD(NOW(), INTERVAL 1 HOUR), :ip)'
                );
                $stmt->execute([
                    ':u' => $userId, ':th' => $tokenHash,
                    ':ip' => $enc->anonHash($req->ip()),
                ]);
                Logger::audit('password_reset.request', ['user_id' => $userId]);
                // TODO: invio mail con link /password-reset/conferma?token=$token
                // Per MVP: log (rimosso prima di produzione reale)
                Logger::info('password_reset.token_generated', ['user_id' => $userId, 'note' => 'mail SMTP non ancora configurata']);
            }
        }
        $this->flashInfo('Se l\'email esiste, riceverai un link di recupero entro pochi minuti.');
        return $this->redirect('/login');
    }

    public function showReset(Request $req, array $params): Response
    {
        $token = (string) $req->query('token');
        if ($token === '' || !ctype_xdigit($token) || strlen($token) !== 64) return $this->abort(404);
        return $this->view('auth/password_reset_form', [
            'title' => 'Imposta nuova password',
            'token' => $token,
        ]);
    }

    public function reset(Request $req, array $params): Response
    {
        $v = Validator::make($req->all(), [
            'token'    => ['required','string','regex:/^[a-f0-9]{64}$/'],
            'password' => ['required','password_strong','confirmed'],
        ]);
        if (!$v->passes()) {
            $this->flashError('Verifica password (min 12, maiusc/minusc/numeri/simboli).');
            return $this->redirect('/login');
        }
        $clean = $v->clean();
        $tokenHash = hash('sha256', (string) $clean['token']);

        $stmt = Database::pdo()->prepare(
            'SELECT user_id FROM password_resets
              WHERE token_hash = :h AND purpose = "password_reset"
                AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([':h' => $tokenHash]);
        $userId = (int) ($stmt->fetchColumn() ?: 0);
        if ($userId <= 0) {
            $this->flashError('Token non valido o scaduto.');
            return $this->redirect('/login');
        }

        Database::transaction(function (PDO $pdo) use ($userId, $clean, $tokenHash) {
            $newHash = password_hash((string) $clean['password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare('UPDATE users SET password_hash = :p, failed_logins = 0, locked_until = NULL WHERE id = :u')
                ->execute([':p' => $newHash, ':u' => $userId]);
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE token_hash = :h')
                ->execute([':h' => $tokenHash]);
        });

        Logger::audit('password_reset.success', ['user_id' => $userId]);
        $this->flashSuccess('Password aggiornata. Ora puoi accedere.');
        return $this->redirect('/login');
    }
}
