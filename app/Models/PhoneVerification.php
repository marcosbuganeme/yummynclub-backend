<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class PhoneVerification extends Model
{
    protected $fillable = [
        'user_id',
        'phone',
        'code',
        'expires_at',
        'verified_at',
        'ip_address',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * Relacionamento com usuário
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Verificar se o código está expirado
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Verificar se o código é válido
     */
    public function isValid(string $code): bool
    {
        return !$this->isExpired() 
            && $this->code === $code 
            && is_null($this->verified_at)
            && $this->attempts < 5; // Máximo de 5 tentativas
    }

    /**
     * Incrementar tentativas
     */
    public function incrementAttempts(): void
    {
        $this->increment('attempts');
    }

    /**
     * Marcar como verificado
     */
    public function markAsVerified(): void
    {
        $this->update(['verified_at' => now()]);
    }
}
