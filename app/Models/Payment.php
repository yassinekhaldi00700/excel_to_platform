<?php

namespace App\Models;

use App\Support\Activity;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $guarded = ['id'];

    public const TYPES = [
        'paiement' => ['Paiement', 'bg-emerald-100 text-emerald-800'],
        'remboursement' => ['Remboursement', 'bg-rose-100 text-rose-800'],
        'regularisation' => ['Régularisation', 'bg-violet-100 text-violet-800'],
        'ajustement' => ['Ajustement import', 'bg-slate-100 text-slate-700'],
    ];

    /** When false, creating/deleting does not write log entries nor refresh the student (bulk operations). */
    public static bool $events = true;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'due_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function typeClass(): string
    {
        return self::TYPES[$this->type][1] ?? 'bg-slate-100 text-slate-700';
    }

    public function summary(): string
    {
        return $this->typeLabel().' '.Fmt::money($this->amount).' MAD'
            .($this->mode ? ' — '.$this->mode : '')
            .($this->paid_on ? ' — '.$this->paid_on->format('d/m/Y') : '');
    }

    /** Can this user delete/correct this payment? Admin: always. Cashier: own payments, same day. */
    public function canBeDeletedBy(User $user): bool
    {
        if ($this->year?->is_closed) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return $user->hasRole(User::ROLE_CASHIER)
            && $this->created_by === $user->id
            && $this->created_at?->isToday();
    }

    /** Normalises the payment-method spellings found in the Excel files. */
    public static function normalizeMode(?string $mode): ?string
    {
        $m = trim((string) $mode);
        if ($m === '' || strtoupper($m) === 'NONE' || $m === '0') {
            return null;
        }
        $u = strtoupper(str_replace(['É', 'È', 'Ê', 'é', 'è', 'ê'], 'E', $m));

        return match (true) {
            in_array($u, ['ESP', 'ESPECES', 'ESPECE', 'ESPECES.', 'CASH']) => 'Espèces',
            in_array($u, ['CHQ', 'CHEQUE', 'CHEQUES', 'CH']) => 'Chèque',
            str_starts_with($u, 'VIRE') || str_starts_with($u, 'VIRT') => $u === 'VIREMENT' || str_starts_with($u, 'VIRELMENT') || str_starts_with($u, 'VIRELENT') ? 'Virement' : $m,
            $u === 'CASHPOOLING' => 'Cashpooling',
            in_array($u, ['CBB', 'CMI', 'TPE', 'CP']) => $u,
            $u === 'E-COM' || $u === 'ECOM' => 'E-COM',
            default => $m,
        };
    }

    protected static function booted(): void
    {
        static::created(function (Payment $p) {
            if (! self::$events) {
                return;
            }
            $p->student?->refreshEncaissement();
            Activity::log('payment_added', $p->summary(), 'student', $p->student_id, $p->student?->label(), [
                'paiement' => ['old' => null, 'new' => $p->summary()],
            ]);
        });

        static::deleted(function (Payment $p) {
            if (! self::$events) {
                return;
            }
            $p->student?->refreshEncaissement();
            Activity::log('payment_deleted', $p->summary(), 'student', $p->student_id, $p->student?->label(), [
                'paiement' => ['old' => $p->summary(), 'new' => null],
            ]);
        });
    }
}
