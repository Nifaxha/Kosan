<?php

declare(strict_types=1);

namespace App\Support;

final class PhoneNormalizer
{
    /**
     * Ubah berbagai format nomor Indonesia menjadi digit baku "628xxx".
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            return '62'.substr($digits, 3);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Format ramah dibaca untuk tampilan UI: "0812-3456-7890".
     */
    public static function toDisplay(string $phone): string
    {
        $normalized = self::normalize($phone);
        $local = str_starts_with($normalized, '62')
            ? '0'.substr($normalized, 2)
            : $normalized;

        return trim(chunk_split($local, 4, '-'), '-');
    }

    public static function isValidIndonesianMobile(string $phone): bool
    {
        $normalized = self::normalize($phone);

        return preg_match('/^628[1-9][0-9]{7,11}$/', $normalized) === 1;
    }
}