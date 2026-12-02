<?php

namespace App\Support;

use App\Models\Student;

/**
 * Display helpers for student values.
 */
class Fmt
{
    public static function money($v, int $dec = 2): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        $v = (float) $v;
        $dec = floor($v) == $v ? 0 : $dec;

        return number_format($v, $dec, ',', ' ');
    }

    public static function rate($v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $v * 100, 2, ',', ' '), '0'), ',').' %';
    }

    public static function value(string $key, $v): string
    {
        $type = Student::column($key)['type'] ?? 'string';

        return match ($type) {
            'money' => self::money($v),
            'rate' => self::rate($v),
            'int' => $v === null ? '' : (string) $v,
            default => (string) ($v ?? ''),
        };
    }

    /** Value shown in the activity log (raw value of any type). */
    public static function logValue(?string $subjectType, string $key, $v): string
    {
        if ($v === null || $v === '') {
            return '∅';
        }
        if ($subjectType === 'student' && Student::column($key)) {
            return self::value($key, $v);
        }

        return is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
    }

    public static function isNumeric(string $key): bool
    {
        return in_array(Student::column($key)['type'] ?? '', ['money', 'rate', 'int'], true);
    }
}
