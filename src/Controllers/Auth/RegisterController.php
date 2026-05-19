<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Env;
use App\Core\Encryption;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Data\ToscanaGeo;
use App\Services\PendingRegistrationStore;
use PDO;

final class RegisterController extends BaseController
{
    public function showForm(Request $req, array $params): Response
    {
        return $this->view('auth/register', [
            'title' => 'Registrazione azienda — Waste Exchange Textile',
        ]);
    }

    public function store(Request $req, array $params): Response
    {
        // 1) Validazione campo-per-campo — errori specifici, non generici
        $v = Validator::make($req->all(), [
            'ragione_sociale' => ['required','string','min:3','max:200','no_html'],
            'partita_iva'     => ['required','string','piva_it'],
            'provincia'       => ['required','string','max:50','no_html'],
            'comune'          => ['required','string','max:80','no_html'],
            'email'           => ['required','email','max:255'],
            'telefono'        => ['string','max:30'],
            'password'        => ['required','password_strong','confirmed'],
            'accetta_privacy' => ['accepted'],
        ]);

        $errors = $v->passes() ? [] : $v->errors();

        // Validazione geo: provincia e comune devono essere coerenti
        if (empty($errors)) {
            $prov = (string) $v->clean()['provincia'];
            $com  = (string) $v->clean()['comune'];
            if (!ToscanaGeo::isValidProvincia($prov)) {
                $errors['provincia'] = 'Provincia non valida.';
            } elseif (!ToscanaGeo::isValidComune($prov, $com)) {
                $errors['comune'] = 'Comune non valido per la provincia selezionata.';
            }
        }

        if (!empty($errors)) {
            flash_old($req->all());
            $_SESSION['_field_errors'] = $errors;
            $first = (string) (array_values($errors)[0] ?? 'Errore di validazione');
            $this->flashError($first . ' (campo: ' . array_key_first($errors) . ')');
            Logger::info('register.validation_fail', ['errors' => array_keys($errors)]);
            return $this->redirect('/registrazione');
        }
        $c = $v->clean();
        // Deriva area enum DB da provincia/comune (backward compat schema)
        $c['area'] = ToscanaGeo::deriveArea((string) $c['provincia'], (string) $c['comune']);

        // 2) Prepara payload cifrato — funziona DB-up o DB-down
        $enc = new Encryption(
            (string) Env::required('APP_KEY'),
            (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
        );
        $emailHash = $enc->deterministicHash((string) $c['email']);
        $pivaHash  = hash('sha256', strtolower((string) $c['partita_iva']));
        $emailEnc  = $enc->encrypt((string) $c['email']);
        $phoneEnc  = !empty($c['telefono']) ? $enc->encrypt((string) $c['telefono']) : null;
        $passHash  = password_hash((string) $c['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        $payload = [
            'ragione_sociale'  => $c['ragione_sociale'],
            'partita_iva'      => $c['partita_iva'],
            'partita_iva_hash' => $pivaHash,
            'area'             => $c['area'],           // derivata da provincia/comune
            'provincia'        => $c['provincia'],
            'comune'           => $c['comune'],
            'email_hash'       => $emailHash,
            'email_enc'        => $emailEnc,
            'phone_enc'        => $phoneEnc,
            'password_hash'    => $passHash,
        ];

        // 3) Prova DB
        $pdo = Database::tryPdo();
        if ($pdo !== null) {
            try {
                // Duplicate check
                $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email_hash = :h LIMIT 1');
                $stmt->execute([':h' => $emailHash]);
                if ($stmt->fetchColumn()) {
                    $this->flashError('Email gia\' registrata. Usa il form di accesso.');
                    return $this->redirect('/login');
                }
                $stmt = $pdo->prepare('SELECT 1 FROM companies WHERE partita_iva_hash = :h LIMIT 1');
                $stmt->execute([':h' => $pivaHash]);
                if ($stmt->fetchColumn()) {
                    $this->flashError('Partita IVA gia\' registrata da un altro account.');
                    return $this->redirect('/registrazione');
                }

                $userId = Database::transaction(function (PDO $pdo) use ($payload) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO companies (ragione_sociale, partita_iva, partita_iva_hash, area, citta, descrizione, status)
                         VALUES (:rs, :pi, :ph, :ar, :ci, :de, "pending")'
                    );
                    $stmt->execute([
                        ':rs' => $payload['ragione_sociale'],
                        ':pi' => $payload['partita_iva'],
                        ':ph' => $payload['partita_iva_hash'],
                        ':ar' => $payload['area'],
                        ':ci' => $payload['comune'] ?? '',
                        ':de' => 'Provincia: ' . ($payload['provincia'] ?? ''),
                    ]);
                    $companyId = (int) $pdo->lastInsertId();

                    $stmt = $pdo->prepare(
                        'INSERT INTO users
                            (company_id, email_enc, email_hash, phone_enc, password_hash, role_level, status)
                         VALUES (:cid, :ee, :eh, :pe, :pw, 2, "pending")'
                    );
                    $stmt->bindValue(':cid', $companyId, PDO::PARAM_INT);
                    $stmt->bindValue(':ee', $payload['email_enc'], PDO::PARAM_LOB);
                    $stmt->bindValue(':eh', $payload['email_hash'], PDO::PARAM_STR);
                    $stmt->bindValue(':pe', $payload['phone_enc'],
                        $payload['phone_enc'] === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
                    $stmt->bindValue(':pw', $payload['password_hash'], PDO::PARAM_STR);
                    $stmt->execute();
                    return (int) $pdo->lastInsertId();
                });

                Logger::audit('user.register', [
                    'user_id' => $userId,
                    'ip_hash' => substr($enc->anonHash($req->ip()), 0, 12),
                    'channel' => 'direct',
                ]);
                return $this->renderSuccess($userId, 'direct');
            } catch (\PDOException $e) {
                // Fallback su pending store
                Logger::warning('register.db_fail_fallback_pending', [
                    'sql_state' => $e->getCode(),
                    'msg'       => $e->getMessage(),
                ]);
                return $this->savePending($payload, $req, $enc);
            } catch (\Throwable $e) {
                Logger::error('register.fail', ['msg' => $e->getMessage()]);
                $this->flashError('Errore inatteso. Riprova fra qualche minuto.');
                return $this->redirect('/registrazione');
            }
        }

        // 4) DB down → fallback pending
        return $this->savePending($payload, $req, $enc);
    }

    private function savePending(array $payload, Request $req, Encryption $enc): Response
    {
        try {
            $store = new PendingRegistrationStore();
            $token = $store->save($payload);
            Logger::audit('user.register.queued', [
                'token'   => substr($token, 0, 8),
                'ip_hash' => substr($enc->anonHash($req->ip()), 0, 12),
                'channel' => 'pending',
            ]);
            return $this->renderSuccess(null, 'pending');
        } catch (\Throwable $e) {
            Logger::error('register.pending_fail', ['msg' => $e->getMessage()]);
            $this->flashError('Servizio momentaneamente saturo. Riprova fra qualche minuto.');
            return $this->redirect('/registrazione');
        }
    }

    private function renderSuccess(?int $userId, string $channel): Response
    {
        return $this->view('auth/register_success', [
            'title'   => 'Registrazione ricevuta',
            'user_id' => $userId,
            'channel' => $channel,  // 'direct' | 'pending'
        ]);
    }

    public function verifyEmail(Request $req, array $params): Response
    {
        $this->flashInfo('Funzione verifica email automatica non ancora attiva. Account verificato manualmente da admin.');
        return $this->redirect('/login');
    }
}
