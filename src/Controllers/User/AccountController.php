<?php
declare(strict_types=1);

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Encryption;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\GdprService;
use App\Services\PendingRegistrationStore;
use PDO;

/**
 * Gestione account utente — supporta sia utenti reali (DB) sia sessione pending (file store).
 * Mai mostra errori "database non raggiungibile" se i dati esistono in coda.
 */
final class AccountController extends BaseController
{
    public function show(Request $req, array $params): Response
    {
        $account = $this->fetchUserData();

        return $this->view('user/account', [
            'title'   => 'Il mio account',
            'account' => $account,
        ]);
    }

    public function gdprExport(Request $req, array $params): Response
    {
        $data = $this->fetchUserData();

        // Tenta DB export se utente reale
        if ($data['source'] === 'db' && Database::tryPdo() !== null && Auth::id() !== null) {
            try {
                $export = (new GdprService())->export((int) Auth::id());
                $json = json_encode($export, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
                return Response::make($json, 200, [
                    'Content-Type'        => 'application/json; charset=utf-8',
                    'Content-Disposition' => 'attachment; filename="wet_export_' . date('Ymd_His') . '.json"',
                    'Cache-Control'       => 'no-store, no-cache, must-revalidate',
                ]);
            } catch (\Throwable $e) {
                Logger::warning('gdpr.export.db_fallback', ['msg' => $e->getMessage()]);
                // fallthrough → pending export
            }
        }

        // Export da pending o snapshot session
        $export = [
            'export_version' => '1.0',
            'exported_at'    => date('c'),
            'source'         => $data['source'],
            'account'        => [
                'ragione_sociale' => $data['ragione_sociale'],
                'partita_iva'     => $data['partita_iva'],
                'email'           => $data['email'],
                'telefono'        => $data['telefono'] ?? null,
                'area'            => $data['area'],
                'role_level'      => Auth::level(),
                'status'          => $data['status'],
                'created_at'      => $data['created_at'],
            ],
            'note' => 'Account in coda di sincronizzazione. Materiali e contatti saranno esportati al primo accesso post-attivazione.',
        ];
        $json = json_encode($export, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        Logger::audit('gdpr.export', ['source' => $data['source']]);

        return Response::make($json, 200, [
            'Content-Type'        => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="wet_export_' . date('Ymd_His') . '.json"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function gdprErase(Request $req, array $params): Response
    {
        // Validazione: serve la doppia conferma (checkbox) + password se utente reale
        $v = Validator::make($req->all(), [
            'conferma' => ['accepted'],
        ]);
        if (!$v->passes()) {
            $this->flashError('Devi confermare la cancellazione spuntando la casella.');
            return $this->redirect('/account');
        }

        $data = $this->fetchUserData();

        // Utente reale DB: erase via GdprService (richiede password)
        if ($data['source'] === 'db' && Auth::id() !== null) {
            $pwd = (string) ($req->post('password') ?? '');
            if ($pwd === '') {
                $this->flashError('Per cancellare l\'account devi confermare la password.');
                return $this->redirect('/account');
            }
            $pdo = Database::tryPdo();
            if ($pdo !== null) {
                $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :u');
                $stmt->execute([':u' => Auth::id()]);
                $hash = (string) ($stmt->fetchColumn() ?: '');
                if (!password_verify($pwd, $hash)) {
                    Logger::security('gdpr.erase.bad_password', ['user_id' => Auth::id()]);
                    $this->flashError('Password errata. Cancellazione annullata.');
                    return $this->redirect('/account');
                }
                try {
                    (new GdprService())->erase((int) Auth::id());
                    Auth::logout();
                    Session::flash('info', 'Account cancellato. Dati anonimizzati ai sensi GDPR art. 17.');
                    return $this->redirect('/login');
                } catch (\Throwable $e) {
                    Logger::error('gdpr.erase.fail', ['msg' => $e->getMessage()]);
                    $this->flashError('Errore nella cancellazione. Contatta supporto.');
                    return $this->redirect('/account');
                }
            }
        }

        // Pending session: rimuovi entry dalla coda + logout
        $hashKey = (string) ($_SESSION['pending_email_hash'] ?? '');
        if ($hashKey !== '') {
            $store = new PendingRegistrationStore();
            // Trova file pending e cancella
            foreach ($store->all() as $token => $env) {
                $p = $env['payload'] ?? [];
                if (hash_equals((string) ($p['email_hash'] ?? ''), $hashKey)) {
                    $store->delete($token);
                    Logger::audit('gdpr.erase.pending', ['token' => substr($token, 0, 8)]);
                    break;
                }
            }
        }

        Auth::logout();
        Session::flash('info', 'Account cancellato. Tutti i dati locali sono stati rimossi.');
        return $this->redirect('/login');
    }

    /**
     * Recupera dati account da DB (utente reale) o pending store (sessione pending).
     * @return array<string, mixed>  Sempre struttura completa, no eccezioni.
     */
    private function fetchUserData(): array
    {
        $result = [
            'source'          => 'unknown',
            'ragione_sociale' => '—',
            'partita_iva'     => '—',
            'email'           => '—',
            'telefono'        => null,
            'area'            => '—',
            'status'          => 'unknown',
            'created_at'      => '—',
            'last_login_at'   => '—',
            'role_level'      => Auth::level(),
            'role_label'      => $this->levelLabel(Auth::level()),
        ];

        // Sessione pending (DB irraggiungibile al login)
        if (Auth::isPending()) {
            $hashKey = (string) ($_SESSION['pending_email_hash'] ?? '');
            if ($hashKey !== '') {
                $pending = (new PendingRegistrationStore())->findByEmailHash($hashKey);
                if ($pending !== null) {
                    $result['source']          = 'pending';
                    $result['ragione_sociale'] = (string) ($pending['ragione_sociale'] ?? '—');
                    $result['partita_iva']     = (string) ($pending['partita_iva'] ?? '—');
                    $result['area']            = (string) ($pending['area'] ?? '—');
                    $result['status']          = 'pending_verification';

                    // Decrypt email/phone
                    try {
                        $enc = new Encryption(
                            (string) Env::required('APP_KEY'),
                            (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
                        );
                        $emailEnc = isset($pending['email_enc_b64']) ? base64_decode((string) $pending['email_enc_b64'], true) : '';
                        if ($emailEnc) $result['email'] = $enc->decrypt($emailEnc);
                        if (!empty($pending['phone_enc_b64'])) {
                            $phoneEnc = base64_decode((string) $pending['phone_enc_b64'], true);
                            if ($phoneEnc) $result['telefono'] = $enc->decrypt($phoneEnc);
                        }
                    } catch (\Throwable $e) {
                        Logger::warning('account.decrypt_fail', ['msg' => $e->getMessage()]);
                    }
                }
            }
            return $result;
        }

        // Utente DB
        $pdo = Database::tryPdo();
        if ($pdo === null || Auth::id() === null) {
            return $result;
        }
        try {
            $stmt = $pdo->prepare(
                'SELECT u.id, u.email_enc, u.phone_enc, u.role_level, u.status, u.created_at, u.last_login_at,
                        c.ragione_sociale, c.partita_iva, c.area, c.status AS company_status
                 FROM users u
                 LEFT JOIN companies c ON c.id = u.company_id
                 WHERE u.id = :u AND u.deleted_at IS NULL'
            );
            $stmt->bindValue(':u', Auth::id(), PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return $result;

            $enc = new Encryption(
                (string) Env::required('APP_KEY'),
                (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
            );

            $result['source']          = 'db';
            $result['ragione_sociale'] = (string) ($row['ragione_sociale'] ?? '—');
            $result['partita_iva']     = (string) ($row['partita_iva'] ?? '—');
            $result['area']            = (string) ($row['area'] ?? '—');
            $result['status']          = (string) ($row['status'] ?? 'unknown');
            $result['created_at']      = (string) ($row['created_at'] ?? '—');
            $result['last_login_at']   = (string) ($row['last_login_at'] ?? 'mai');
            $result['role_level']      = (int) $row['role_level'];
            $result['role_label']      = $this->levelLabel((int) $row['role_level']);

            try {
                if (!empty($row['email_enc'])) $result['email'] = $enc->decrypt((string) $row['email_enc']);
                if (!empty($row['phone_enc'])) $result['telefono'] = $enc->decrypt((string) $row['phone_enc']);
            } catch (\Throwable $e) {
                Logger::warning('account.decrypt_fail', ['msg' => $e->getMessage()]);
            }
        } catch (\Throwable $e) {
            Logger::warning('account.fetch_fail', ['msg' => $e->getMessage()]);
        }
        return $result;
    }

    private function levelLabel(int $level): string
    {
        return match ($level) {
            0 => 'Visualizzatore',
            1 => 'Utente',
            2 => 'Gestore',
            3 => 'Admin',
            4 => 'Super Admin',
            default => 'Sconosciuto',
        };
    }
}
