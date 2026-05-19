<?php
declare(strict_types=1);

namespace App\Controllers\Public;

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
use App\Services\PendingMaterialStore;
use App\Services\PendingRegistrationStore;
use PDO;

/**
 * Pubblica scarto materiale.
 * Solo utenti loggati (route protetta L1+ in config/routes.php).
 * Dati venditore (ragione_sociale, email, telefono, provincia, comune)
 * vengono auto-prefilled dalla sessione/DB/pending store, MAI chiesti al form.
 */
final class QuickMaterialController extends BaseController
{
    public function showForm(Request $req, array $params): Response
    {
        $seller = $this->fetchSellerInfo();
        return $this->view('public/material_quick_add', [
            'title'  => 'Pubblica Scarto Tessile',
            'seller' => $seller,
        ]);
    }

    public function store(Request $req, array $params): Response
    {
        // Solo campi PUBBLICI del materiale (no dati venditore — auto-fill server-side)
        $v = Validator::make($req->all(), [
            'titolo'       => ['required','string','min:3','max:200','xss_strip'],
            'categoria'    => ['required','enum:ritagli,filati,tessuti,denim,surplus,altro'],
            'quantita_kg' => ['required','numeric','min:0.01','max:100000'],
            'unita'        => ['enum:kg,tonnellate,metri,pezzi,bobine'],
            'composizione' => ['string','max:200','xss_strip'],
            'colore'       => ['string','max:50','xss_strip'],
            'descrizione' => ['string','max:2000','xss_strip'],
            'prezzo'       => ['numeric','min:0','max:1000000'],
        ]);

        if (!$v->passes()) {
            flash_old($req->all());
            $_SESSION['_field_errors'] = $v->errors();
            $first = (string) (array_values($v->errors())[0] ?? 'Verifica i campi');
            $this->flashError($first . ' (campo: ' . array_key_first($v->errors()) . ')');
            return $this->redirect('/pubblica');
        }
        $clean = $v->clean();
        $clean['unita'] = $clean['unita'] ?? 'kg';

        // AUTO-FILL dati venditore da sessione/DB/store — MAI dall'input utente
        $seller = $this->fetchSellerInfo();
        $clean['ragione_sociale']    = $seller['ragione_sociale'] ?? 'Azienda';
        $clean['area']               = $seller['area']            ?? 'altro';
        $clean['provincia_venditore']= $seller['provincia']       ?? '';
        $clean['comune_venditore']   = $seller['comune']          ?? '';
        $clean['email_venditore']    = $seller['email']           ?? '';
        $clean['telefono_venditore'] = $seller['telefono']        ?? '';

        $enc = new Encryption(
            (string) Env::required('APP_KEY'),
            (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
        );
        $ipHash = $enc->anonHash($req->ip());

        // DB-up + L>=2 + company verified → INSERT diretto in DB materials
        $pdo = Database::tryPdo();
        if ($pdo !== null && Auth::hasLevel(2) && Auth::companyId() !== null) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO materials
                        (company_id, created_by, titolo, categoria, quantita_kg, unita, descrizione, area, colore, composizione)
                     VALUES (:c, :u, :t, :cat, :q, :un, :d, :a, :col, :comp)'
                );
                $stmt->execute([
                    ':c'   => Auth::companyId(),
                    ':u'   => Auth::id(),
                    ':t'   => $clean['titolo'],
                    ':cat' => $clean['categoria'],
                    ':q'   => $clean['quantita_kg'],
                    ':un'  => $clean['unita'],
                    ':d'   => $clean['descrizione'] ?? '',
                    ':a'   => $clean['area'],
                    ':col' => $clean['colore'] ?? null,
                    ':comp'=> $clean['composizione'] ?? null,
                ]);
                $matId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO publications (material_id, status) VALUES (:m, "in_revisione")')
                    ->execute([':m' => $matId]);
                Logger::audit('material.create.quick', ['material_id' => $matId, 'user_id' => Auth::id(), 'channel' => 'direct']);
                $this->flashSuccess('Materiale inviato in revisione. Visibile dopo approvazione moderatore (entro 24h).');
                return $this->redirect('/materiali');
            } catch (\Throwable $e) {
                Logger::warning('material.create.quick.db_fallback', ['msg' => $e->getMessage()]);
            }
        }

        // Fallback pending store (sempre disponibile)
        try {
            $store = new PendingMaterialStore();
            $clean['ip_hash'] = $ipHash;
            $token = $store->save($clean);
            Logger::audit('material.create.quick', ['token' => substr($token, 0, 8), 'channel' => 'pending']);
            $this->flashSuccess('Materiale pubblicato. Visibile subito nella bacheca.');
            return $this->redirect('/materiali');
        } catch (\Throwable $e) {
            Logger::error('material.create.quick.fail', ['msg' => $e->getMessage()]);
            $this->flashError('Errore nel salvataggio. Riprova fra qualche minuto.');
            return $this->redirect('/pubblica');
        }
    }

    /**
     * Recupera dati venditore loggato — DB (utente reale) o pending store.
     * @return array<string, string>
     */
    private function fetchSellerInfo(): array
    {
        $out = [
            'ragione_sociale' => '',
            'email'           => '',
            'telefono'        => '',
            'provincia'       => '',
            'comune'          => '',
            'area'            => 'altro',
        ];

        try {
            $enc = new Encryption(
                (string) Env::required('APP_KEY'),
                (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm')
            );

            if (Auth::isPending()) {
                $hashKey = (string) ($_SESSION['pending_email_hash'] ?? '');
                if ($hashKey !== '') {
                    $pending = (new PendingRegistrationStore())->findByEmailHash($hashKey);
                    if ($pending) {
                        $out['ragione_sociale'] = (string) ($pending['ragione_sociale'] ?? '');
                        $out['provincia']       = (string) ($pending['provincia'] ?? '');
                        $out['comune']          = (string) ($pending['comune'] ?? '');
                        $out['area']            = (string) ($pending['area'] ?? 'altro');
                        if (!empty($pending['email_enc_b64'])) {
                            $enc_b = base64_decode((string) $pending['email_enc_b64'], true);
                            if ($enc_b) $out['email'] = $enc->decrypt($enc_b);
                        }
                        if (!empty($pending['phone_enc_b64'])) {
                            $enc_b = base64_decode((string) $pending['phone_enc_b64'], true);
                            if ($enc_b) $out['telefono'] = $enc->decrypt($enc_b);
                        }
                    }
                }
                return $out;
            }

            $pdo = Database::tryPdo();
            if ($pdo !== null && Auth::id() !== null) {
                $stmt = $pdo->prepare(
                    'SELECT u.email_enc, u.phone_enc, c.ragione_sociale, c.area, c.citta
                     FROM users u
                     LEFT JOIN companies c ON c.id = u.company_id
                     WHERE u.id = :u AND u.deleted_at IS NULL'
                );
                $stmt->bindValue(':u', Auth::id(), PDO::PARAM_INT);
                $stmt->execute();
                $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                if ($row) {
                    $out['ragione_sociale'] = (string) ($row['ragione_sociale'] ?? '');
                    $out['area']            = (string) ($row['area'] ?? 'altro');
                    $out['comune']          = (string) ($row['citta'] ?? '');
                    if (!empty($row['email_enc'])) $out['email']    = $enc->decrypt((string) $row['email_enc']);
                    if (!empty($row['phone_enc'])) $out['telefono'] = $enc->decrypt((string) $row['phone_enc']);
                }
            }
        } catch (\Throwable $e) {
            Logger::warning('quickmat.seller_fetch_fail', ['msg' => $e->getMessage()]);
        }
        return $out;
    }
}
