<?php
declare(strict_types=1);

final class SessionUnavailable extends RuntimeException {}

function sessionStorageDirectory(): ?string
{
    $storage = dirname(__DIR__).'/storage';
    $directory = $storage.'/sessions';
    if (is_link($storage) || is_link($directory)) return null;
    if (!is_dir($directory)) {
        @mkdir($directory, 0700);
        clearstatcache(true, $directory);
    }
    if (is_link($directory) || !is_dir($directory) || !is_readable($directory)
        || !is_writable($directory) || !is_executable($directory)) return null;
    if (function_exists('posix_geteuid') && fileowner($directory) !== posix_geteuid()) return null;
    $mode = fileperms($directory);
    return $mode !== false && ($mode & 0777) === 0700 ? $directory : null;
}

function startPrivateSession(string $name, array $options): void
{
    $directory = sessionStorageDirectory();
    if ($directory === null) {
        error_log('AutoFence: storage/sessions wymaga dostępu dla PHP i uprawnień 0700.');
        throw new SessionUnavailable('Katalog sesji jest niedostępny.');
    }
    if (@ini_set('session.save_handler', 'files') === false
        || @ini_set('session.save_path', $directory) === false
        || @ini_set('session.use_trans_sid', '0') === false
        || !session_name($name)
        || !@session_start($options + ['gc_probability'=>1,'gc_divisor'=>100])) {
        error_log('AutoFence: nie udało się otworzyć sesji w storage/sessions.');
        throw new SessionUnavailable('Obsługa sesji jest niedostępna.');
    }
}

function sessionUnavailableResponse(): void
{
    http_response_code(503);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Obsługa sesji jest chwilowo niedostępna. Spróbuj ponownie później.';
}
