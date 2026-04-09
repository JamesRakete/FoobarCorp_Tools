use Throwable;

<?php
declare(strict_types=1);

/**
 * Example utils.php
 *
 * Lightweight collection of utility functions and a tiny logger for demo purposes.
 * Place this file in app/utils.php
 */

namespace App\Utils;


final class Utils
{
    private function __construct() {}

    /**
     * Get a value from a nested array using dot notation.
     */
    public static function arrayGet(array $array, string $key, $default = null)
    {
        if ($key === '') {
            return $array;
        }
        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }
        return $array;
    }

    /**
     * Set a value in a nested array using dot notation.
     */
    public static function arraySet(array &$array, string $key, $value): void
    {
        $segments = $key === '' ? [] : explode('.', $key);
        while (count($segments) > 1) {
            $segment = array_shift($segments);
            if (!isset($array[$segment]) || !is_array($array[$segment])) {
                $array[$segment] = [];
            }
            $array = &$array[$segment];
        }
        if (count($segments) === 1) {
            $array[array_shift($segments)] = $value;
        }
    }

    /**
     * Check if a nested key exists (dot notation).
     */
    public static function arrayHas(array $array, string $key): bool
    {
        foreach (explode('.', $key) as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return false;
            }
            $array = $array[$segment];
        }
        return true;
    }

    /**
     * Flatten a multi-dimensional array to single level with dot keys.
     */
    public static function flatten(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $k => $v) {
            $key = $prefix === '' ? $k : ($prefix . '.' . $k);
            if (is_array($v)) {
                $result = array_merge($result, self::flatten($v, $key));
            } else {
                $result[$key] = $v;
            }
        }
        return $result;
    }

    /**
     * Convert bytes to human-readable string.
     */
    public static function bytesToHuman(int $bytes, int $decimals = 2): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $pow = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $pow);
        return round($value, $decimals) . ' ' . $units[$pow];
    }

    /**
     * Create a URL-friendly slug from a string.
     */
    public static function slugify(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        return strtolower($text) !== '' ? strtolower($text) : 'n-a';
    }

    /**
     * Simple email validator.
     */
    public static function isEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Generate a random password.
     */
    public static function randomPassword(int $length = 12): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+';
        $max = strlen($chars) - 1;
        $pw = '';
        for ($i = 0; $i < $length; $i++) {
            $pw .= $chars[random_int(0, $max)];
        }
        return $pw;
    }

    /**
     * Retry a callable a number of times with optional delay (ms).
     */
    public static function retry(callable $fn, int $attempts = 3, int $delayMs = 100)
    {
        $lastEx = null;
        for ($i = 0; $i < $attempts; $i++) {
            try {
                return $fn();
            } catch (Throwable $e) {
                $lastEx = $e;
                if ($delayMs > 0) {
                    usleep($delayMs * 1000);
                }
            }
        }
        if ($lastEx) {
            throw $lastEx;
        }
        return null;
    }
}

/**
 * Tiny file-based logger (append-only).
 */
final class Logger
{
    private string $path;
    private string $level;

    public function __construct(string $path = __DIR__ . '/../storage/logs/app.log', string $level = 'info')
    {
        $this->path = $path;
        $this->level = $level;
        @mkdir(dirname($this->path), 0775, true);
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $ts = date('Y-m-d H:i:s');
        $ctx = $context ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
        $line = sprintf("[%s] %s: %s %s\n", $ts, strtoupper($level), $message, $ctx);
        file_put_contents($this->path, $line, FILE_APPEND | LOCK_EX);
    }

    public function info(string $message, array $context = []): void { $this->log('info', $message, $context); }
    public function warn(string $message, array $context = []): void { $this->log('warn', $message, $context); }
    public function error(string $message, array $context = []): void { $this->log('error', $message, $context); }
}

/**
 * Example usage (remove or comment out in production):
 *
 * $cfg = ['db' => ['host' => '127.0.0.1', 'port' => 3306]];
 * Utils::arraySet($cfg, 'app.name', 'Foobar');
 * echo Utils::arrayGet($cfg, 'app.name');
 *
 * $logger = new Logger();
 * $logger->info('Started', ['pid' => getmypid()]);
 */