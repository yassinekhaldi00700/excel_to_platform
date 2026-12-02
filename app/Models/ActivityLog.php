<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public const ACTIONS = [
        'created' => ['Création', 'bg-emerald-100 text-emerald-800'],
        'updated' => ['Modification', 'bg-amber-100 text-amber-800'],
        'deleted' => ['Suppression', 'bg-rose-100 text-rose-800'],
        'login' => ['Connexion', 'bg-sky-100 text-sky-800'],
        'logout' => ['Déconnexion', 'bg-slate-100 text-slate-700'],
        'login_failed' => ['Échec connexion', 'bg-rose-100 text-rose-800'],
        'import' => ['Import', 'bg-violet-100 text-violet-800'],
        'export' => ['Export', 'bg-indigo-100 text-indigo-800'],
        'payment_added' => ['Paiement ajouté', 'bg-emerald-100 text-emerald-800'],
        'payment_deleted' => ['Paiement supprimé', 'bg-rose-100 text-rose-800'],
        'payment_batch' => ['Lot de paiements', 'bg-teal-100 text-teal-800'],
        'year' => ['Année universitaire', 'bg-brand-100 text-brand-800'],
        'situation' => ['Consultation', 'bg-slate-100 text-slate-600'],
    ];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action][0] ?? ucfirst($this->action);
    }

    public function actionClass(): string
    {
        return self::ACTIONS[$this->action][1] ?? 'bg-slate-100 text-slate-700';
    }

    public function fieldLabel(string $key): string
    {
        if ($key === 'paiement') {
            return 'Paiement';
        }
        if ($this->subject_type === 'student') {
            return Student::column($key)['label'] ?? $key;
        }

        return $key;
    }
}
