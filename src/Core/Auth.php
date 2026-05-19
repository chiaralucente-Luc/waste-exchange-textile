<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function id(): ?int
    {
        // Sessione pending (DB down al login) → nessun id reale
        if (!empty($_SESSION['account_pending'])) return null;
        $id = $_SESSION['uid'] ?? null;
        if ($id === null) return null;
        if (is_int($id)) return $id > 0 ? $id : null;
        if (is_numeric($id)) {
            $i = (int) $id;
            return $i > 0 ? $i : null;
        }
        return null;
    }

    public static function level(): int
    {
        return (int) ($_SESSION['lvl'] ?? -1);
    }

    public static function companyId(): ?int
    {
        if (!empty($_SESSION['account_pending'])) return null;
        $c = $_SESSION['cid'] ?? null;
        return is_int($c) ? $c : (is_numeric($c) ? (int) $c : null);
    }

    public static function check(): bool
    {
        // Sessione valida sia con uid reale che con account_pending
        return isset($_SESSION['uid']) || !empty($_SESSION['account_pending']);
    }

    public static function isPending(): bool
    {
        return !empty($_SESSION['account_pending']);
    }

    public static function login(?int $userId, int $level, ?int $companyId): void
    {
        Session::regenerate();
        $_SESSION['uid']        = $userId;
        $_SESSION['lvl']        = $level;
        $_SESSION['cid']        = $companyId;
        $_SESSION['_logged_at'] = time();
        Csrf::rotate();
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function hasLevel(int $min): bool
    {
        return self::check() && self::level() >= $min;
    }
}
