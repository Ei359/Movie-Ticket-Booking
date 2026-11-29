<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/includes/db.php';

function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminIsLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && (int) $_SESSION['admin_id'] > 0;
}

function adminRedirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function adminRequireAuth(): void
{
    if (!adminIsLoggedIn()) {
        adminSetFlash('Please sign in to continue.', 'warning');
        adminRedirect('login.php');
    }
}

function adminCsrfToken(): string
{
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['admin_csrf_token'];
}

function adminVerifyCsrf(mixed $token): bool
{
    return $token !== ''
        && !empty($_SESSION['admin_csrf_token'])
        && hash_equals((string) $_SESSION['admin_csrf_token'], (string) $token);
}

function adminSetFlash(string $message, string $type = 'success'): void
{
    $allowed = ['success', 'danger', 'warning', 'info'];

    $_SESSION['admin_flash'] = [
        'message' => $message,
        'type' => in_array($type, $allowed, true) ? $type : 'info',
    ];
}

function adminGetFlash(): ?array
{
    $flash = isset($_SESSION['admin_flash'])
        ? $_SESSION['admin_flash']
        : null;

    unset($_SESSION['admin_flash']);

    return is_array($flash) ? $flash : null;
}

function adminTextLength(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    return strlen($text);
}

function adminExcerpt(string $text, int $limit = 190): string
{
    $text = trim($text);

    if (adminTextLength($text) <= $limit) {
        return $text;
    }

    if (function_exists('mb_substr')) {
        return rtrim(mb_substr($text, 0, $limit - 1, 'UTF-8')) . '…';
    }

    return rtrim(substr($text, 0, $limit - 3)) . '...';
}

function adminMoney(float|int|string $amount): string
{
    return number_format((float) $amount, 0) . ' MMK';
}

function adminPosterFile(string $poster): ?string
{
    $poster = trim($poster);

    if ($poster === '' || basename($poster) !== $poster) {
        return null;
    }

    $path = dirname(__DIR__, 2) . '/uploads/posters/' . $poster;

    return is_file($path) ? $path : null;
}

function adminDeletePosterIfUnused(PDO $pdo, string $poster): void
{
    $poster = trim($poster);

    if ($poster === '') {
        return;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM movies WHERE poster = ?');
    $stmt->execute([$poster]);

    if ((int) $stmt->fetchColumn() !== 0) {
        return;
    }

    $file = adminPosterFile($poster);

    if ($file !== null) {
        @unlink($file);
    }
}

function adminReturnQuery(array $values): string
{
    $filtered = [];

    foreach ($values as $key => $value) {
        if ($value !== '' && $value !== null) {
            $filtered[$key] = $value;
        }
    }

    return http_build_query($filtered);
}
