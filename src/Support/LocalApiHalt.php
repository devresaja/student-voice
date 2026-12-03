<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Menghentikan router API setelah respons ditangkap, tanpa mematikan
 * permintaan admin yang sedang berjalan.
 */
final class LocalApiHalt extends \RuntimeException
{
}
