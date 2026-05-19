<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Application
{
    private string $root;
    private array $config = [];
    private Router $router;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    public function run(): void
    {
        try {
            $this->bootstrap();
            $this->dispatch();
        } catch (Throwable $e) {
            $this->handleFatal($e);
        }
    }

    private function bootstrap(): void
    {
        // 1. Env
        Env::load($this->root . '/.env');

        // 2. Error handling iniziale
        $debug = (bool) Env::get('APP_DEBUG', false);
        @ini_set('display_errors',         $debug ? '1' : '0');
        @ini_set('display_startup_errors', $debug ? '1' : '0');
        @ini_set('log_errors', '1');
        error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED));

        // 3. Logger
        Logger::init($this->root . '/storage/logs');

        // 4. Global exception/error handlers
        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) return false;
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        set_exception_handler([$this, 'handleFatal']);
        register_shutdown_function(function () {
            $err = error_get_last();
            if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                Logger::critical('fatal_shutdown', $err);
            }
        });

        // 5. Timezone
        date_default_timezone_set((string) Env::get('APP_TIMEZONE', 'UTC'));

        // 6. Carica config
        $this->config['app']      = require $this->root . '/config/app.php';
        $this->config['database'] = require $this->root . '/config/database.php';
        $this->config['session']  = require $this->root . '/config/session.php';
        $this->config['security'] = require $this->root . '/config/security.php';
        $this->config['roles']    = require $this->root . '/config/roles.php';

        // 7. DB (lazy — config only, real connect on first query)
        $dbCfg = $this->config['database']['connections'][$this->config['database']['default']];
        Database::configure($dbCfg);

        // 8. Session (force secure solo se HTTPS o env=production)
        $request = new Request();
        $forceSecure = $request->isHttps() || (Env::get('APP_ENV') === 'production');
        Session::start($this->config['session'], $forceSecure);

        // 9. Shared view data
        View::init($this->root . '/views');
        View::share('app',  $this->config['app']);
        View::share('auth', [
            'check'      => Auth::check(),
            'id'         => Auth::id(),
            'level'      => Auth::level(),
            'company_id' => Auth::companyId(),
        ]);
        View::share('csrf_token', Csrf::token());
        View::share('flash', $_SESSION['_flash'] ?? []);
        $_SESSION['_flash'] = [];

        // Current user info (email + ragione_sociale) per market actions client-side
        $currentUser = null;
        if (Auth::check()) {
            $currentUser = ['email' => null, 'company' => null, 'pending' => Auth::isPending()];
            try {
                if (Auth::isPending()) {
                    $hashKey = (string) ($_SESSION['pending_email_hash'] ?? '');
                    if ($hashKey !== '') {
                        $pending = (new \App\Services\PendingRegistrationStore())->findByEmailHash($hashKey);
                        if ($pending) {
                            $currentUser['company'] = (string) ($pending['ragione_sociale'] ?? '');
                            try {
                                $enc = new Encryption((string) Env::required('APP_KEY'),
                                    (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
                                $emailEnc = !empty($pending['email_enc_b64'])
                                    ? base64_decode((string) $pending['email_enc_b64'], true) : '';
                                if ($emailEnc) $currentUser['email'] = $enc->decrypt($emailEnc);
                            } catch (\Throwable) {}
                        }
                    }
                } elseif (Auth::id() !== null && Database::tryPdo() !== null) {
                    $stmt = Database::pdo()->prepare(
                        'SELECT u.email_enc, c.ragione_sociale
                         FROM users u LEFT JOIN companies c ON c.id=u.company_id
                         WHERE u.id=:u'
                    );
                    $stmt->bindValue(':u', Auth::id(), \PDO::PARAM_INT);
                    $stmt->execute();
                    $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                    if ($row) {
                        $currentUser['company'] = (string) ($row['ragione_sociale'] ?? '');
                        try {
                            $enc = new Encryption((string) Env::required('APP_KEY'),
                                (string) Env::get('ENCRYPTION_CIPHER', 'aes-256-gcm'));
                            if (!empty($row['email_enc'])) $currentUser['email'] = $enc->decrypt((string) $row['email_enc']);
                        } catch (\Throwable) {}
                    }
                }
            } catch (\Throwable) {}
        }
        View::share('current_user', $currentUser);

        // Drena _old da sessione → costante OLD_INPUT per UN solo request, poi cancella
        if (!defined('OLD_INPUT')) {
            define('OLD_INPUT', $_SESSION['_old'] ?? []);
        }
        $_SESSION['_old'] = [];

        // 10. Router
        $this->router = new Router();
        $this->router->load(require $this->root . '/config/routes.php');

        // memorizza request per dispatch
        $this->request = $request;
    }

    private Request $request;

    private function dispatch(): void
    {
        $req = $this->request;

        // Health endpoint shortcut (no full stack)
        if ($req->path() === '/healthz') {
            try {
                Database::pdo()->query('SELECT 1');
                // Health check riuscito = DB up → opportunistic flush coda pending
                $this->maybeFlushPending();
                Response::json(['status' => 'ok', 'ts' => date('c')])->send();
            } catch (Throwable $e) {
                Response::json(['status' => 'fail', 'err' => 'db'], 503)->send();
            }
            return;
        }

        // Per altre richieste autenticate o di lettura, prova flush opportunistic
        // ma con throttle file-based (max 1 ogni 60s globale).
        $this->maybeFlushPending();

        $match = $this->router->match($req->method(), $req->path());
        if ($match === null) {
            Logger::info('http.404', ['path' => $req->path(), 'method' => $req->method()]);
            Response::abort(404)->send();
            return;
        }

        // Auth/Role gate
        $level = $match['level'];
        if ($level === 'guest') {
            if (Auth::check()) {
                Response::redirect('/dashboard')->send();
                return;
            }
        } elseif ($level === 'any') {
            // nessun gate
        } else {
            $min = (int) $level;
            if (!Auth::check()) {
                Session::flash('intended_url', $req->path());
                Response::redirect('/login')->send();
                return;
            }
            if (Auth::level() < $min) {
                Logger::security('authz.deny', [
                    'user_id'  => Auth::id(),
                    'path'     => $req->path(),
                    'required' => $min,
                    'actual'   => Auth::level(),
                ]);
                Response::abort(403)->send();
                return;
            }
        }

        // CSRF per metodi che modificano stato
        if (in_array($req->method(), ['POST','PUT','PATCH','DELETE'], true)) {
            $tok = (string) ($req->post('_csrf') ?? $req->header('X-CSRF-Token'));
            if (!Csrf::verify($tok)) {
                Logger::security('csrf.fail', ['path' => $req->path(), 'user_id' => Auth::id()]);
                Response::abort(419, 'CSRF token mismatch')->send();
                return;
            }
        }

        // Controller dispatch
        [$class, $method] = explode('@', $match['handler']);
        $fqcn = 'App\\Controllers\\' . str_replace('/', '\\', $class);

        if (!class_exists($fqcn)) {
            Logger::error('controller.not_found', ['class' => $fqcn]);
            Response::abort(500)->send();
            return;
        }
        $controller = new $fqcn();
        if (!method_exists($controller, $method)) {
            Logger::error('controller.method_not_found', ['class' => $fqcn, 'method' => $method]);
            Response::abort(500)->send();
            return;
        }

        try {
            $result = $controller->$method($req, $match['params']);
            if ($result instanceof Response) {
                $result->send();
            } elseif (is_string($result)) {
                Response::make($result)->send();
            } elseif (is_array($result) || is_object($result)) {
                Response::json($result)->send();
            }
        } catch (Throwable $e) {
            // Intercetta errore DB → 503 amichevole, non 500 generico
            if ($this->isDatabaseError($e)) {
                Logger::warning('db.unavailable_user_facing', [
                    'path'    => $req->path(),
                    'method'  => $req->method(),
                    'user_id' => Auth::id(),
                ]);
                if ($req->expectsJson()) {
                    Response::json([
                        'status' => 'fail',
                        'error'  => 'db_unavailable',
                        'message' => 'Servizio temporaneamente non disponibile.',
                    ], 503)->send();
                } else {
                    Response::view('errors/503', [
                        'message' => 'Servizio temporaneamente non disponibile. Riprova fra qualche minuto.',
                    ], 503)->send();
                }
                return;
            }
            $this->handleFatal($e);
        }
    }

    /**
     * Tenta flush della coda pending registrations.
     * Throttle file-based: max 1 tentativo / 60s globalmente.
     */
    private function maybeFlushPending(): void
    {
        $lock = $this->root . '/storage/cache/pending_flush.lock';
        $now  = time();
        if (is_file($lock)) {
            $last = (int) @filemtime($lock);
            if ($now - $last < 60) return;
        }
        @file_put_contents($lock, (string) $now);
        @chmod($lock, 0640);
        try {
            (new \App\Services\PendingRegistrationSync())->flush(20);
        } catch (\Throwable $e) {
            Logger::warning('pending_flush.fail', ['msg' => $e->getMessage()]);
        }
    }

    private function isDatabaseError(Throwable $e): bool
    {
        if ($e instanceof \PDOException) return true;
        if (str_contains($e->getMessage(), 'Database connection failed')) return true;
        // Verifica catena cause
        $prev = $e->getPrevious();
        while ($prev !== null) {
            if ($prev instanceof \PDOException) return true;
            $prev = $prev->getPrevious();
        }
        return false;
    }

    public function handleFatal(Throwable $e): void
    {
        $errorId = bin2hex(random_bytes(6));
        Logger::critical('unhandled_exception', [
            'error_id' => $errorId,
            'class'    => $e::class,
            'msg'      => $e->getMessage(),
            'file'     => $e->getFile(),
            'line'     => $e->getLine(),
            'trace'    => $e->getTraceAsString(),
        ]);
        if ((bool) Env::get('APP_DEBUG', false)) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo "EXCEPTION " . $e::class . "\n" . $e->getMessage() . "\n@ " . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString();
        } else {
            Response::abort(500, "Riferimento errore: $errorId")->send();
        }
    }
}
