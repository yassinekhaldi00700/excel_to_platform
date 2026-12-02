<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
            'is_closed' => 'boolean',
        ];
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first() ?? static::orderByDesc('start_year')->first();
    }

    /** "2025-2026" -> "25-26" */
    public function short(): string
    {
        return substr((string) $this->start_year, -2).'-'.substr((string) ($this->start_year + 1), -2);
    }

    /** Short label of the previous year: "24-25" */
    public function previousShort(): string
    {
        return substr((string) ($this->start_year - 1), -2).'-'.substr((string) $this->start_year, -2);
    }

    public function previous(): ?self
    {
        return static::where('start_year', '<', $this->start_year)->orderByDesc('start_year')->first();
    }

    public function makeCurrent(): void
    {
        static::query()->where('id', '!=', $this->id)->update(['is_current' => false]);
        $this->update(['is_current' => true]);
    }

    /** Parses "2026-2027", "2026/2027", "26/27", "26-27" -> 2026 */
    public static function parseStartYear(string $name): ?int
    {
        if (preg_match('/^\s*(\d{2}|\d{4})\s*[-\/]\s*(\d{2}|\d{4})\s*$/', $name, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            $a = $a < 100 ? 2000 + $a : $a;
            $b = $b < 100 ? 2000 + $b : $b;

            return $b === $a + 1 ? $a : null;
        }

        return null;
    }
}
