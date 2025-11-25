<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Validation extends Model
{
    protected $fillable = [
        'user_id',
        'partner_id',
        'subscription_id',
        'validation_type',
        'validation_code',
        'ip_address',
        'user_agent',
        'latitude',
        'longitude',
        'status',
        'failure_reason',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'validated_at' => 'datetime',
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
     * Relacionamento com parceiro
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Relacionamento com assinatura (via Cashier)
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(\Laravel\Cashier\Subscription::class);
    }

    /**
     * Scope para validações bem-sucedidas
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'success');
    }

    /**
     * Scope para validações falhadas
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
