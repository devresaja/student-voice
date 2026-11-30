<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimit
{
    public static function hit(string $bucket, int $max, int $seconds): bool
    {
        $key = $bucket . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $now = time();

        $row = Database::first('SELECT hits, window_start FROM rate_limits WHERE bucket = ?', [$key]);

        if ($row === null || strtotime($row['window_start']) + $seconds < $now) {
            Database::execute(
                'REPLACE INTO rate_limits (bucket, hits, window_start) VALUES (?, 1, NOW())',
                [$key]
            );

            return true;
        }

        if ((int) $row['hits'] >= $max) {
            return false;
        }

        Database::execute('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?', [$key]);

        return true;
    }
}
