<?php

namespace App\Support;

use App\Models\AcademicYear;

/**
 * The academic year the user is currently working on (stored in the session,
 * defaults to the year marked "current" by the admin).
 */
class Year
{
    private static ?AcademicYear $cached = null;

    public static function selected(): ?AcademicYear
    {
        if (self::$cached) {
            return self::$cached;
        }

        $id = session('year_id');
        $year = $id ? AcademicYear::find($id) : null;

        return self::$cached = $year ?? AcademicYear::current();
    }

    public static function select(AcademicYear $year): void
    {
        session(['year_id' => $year->id]);
        self::$cached = $year;
    }

    public static function id(): ?int
    {
        return self::selected()?->id;
    }

    public static function flush(): void
    {
        self::$cached = null;
    }
}
