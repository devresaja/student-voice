<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Aplikasi ini bisa ditaruh di akar domain (landing) atau di subfolder
 * (/admin, /api) pada satu hosting. Semua tautan di dalam template ditulis
 * dari akar aplikasi, lalu digeser sekali di sini.
 */
final class Url
{
    public static function to(string $path): string
    {
        if (BASE_URL === '' || $path === '') {
            return $path;
        }

        // URL absolut, protocol-relative, atau anchor tidak ikut digeser.
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $path;
        }

        if ($path === BASE_URL || str_starts_with($path, BASE_URL . '/')) {
            return $path;
        }

        return BASE_URL . $path;
    }

    /**
     * Geser seluruh tautan di HTML yang sudah dirender. Lebih aman daripada
     * menyisipkan url() ke ratusan atribut yang sebagian berisi PHP.
     */
    public static function rewriteHtml(string $html): string
    {
        if (BASE_URL === '') {
            return $html;
        }

        $result = preg_replace_callback(
            '#\b(href|action|src|data-action)="(/[^"]*)"#',
            static function (array $match): string {
                $value = html_entity_decode($match[2], ENT_QUOTES, 'UTF-8');

                return $match[1] . '="' . htmlspecialchars(self::to($value), ENT_QUOTES, 'UTF-8') . '"';
            },
            $html
        );

        return $result ?? $html;
    }
}
