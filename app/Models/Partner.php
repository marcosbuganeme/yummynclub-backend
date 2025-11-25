<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Partner extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'email',
        'phone',
        'address',
        'street',
        'street_number',
        'neighborhood',
        'city',
        'state',
        'postal_code',
        'complement',
        'reference_points',
        'formatted_address',
        'place_id',
        'address_components',
        'latitude',
        'longitude',
        'qr_code',
        'qr_code_secret',
        'qr_code_expires_at',
        'validation_rules',
        'is_active',
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'qr_code_expires_at' => 'datetime',
            'validation_rules' => 'array',
            'address_components' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Boot do model - gerar slug automaticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($partner) {
            if (empty($partner->slug)) {
                $partner->slug = Str::slug($partner->name);
            }
            if (empty($partner->qr_code)) {
                $partner->qr_code = Str::random(32);
            }
            if (empty($partner->qr_code_secret)) {
                $partner->qr_code_secret = Str::random(64);
            }
        });
    }

    /**
     * Relacionamento com validações
     */
    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class);
    }

    /**
     * Verificar se o QR Code está válido
     */
    public function isQrCodeValid(): bool
    {
        if (!$this->qr_code_expires_at) {
            return true; // QR Code permanente
        }

        return $this->qr_code_expires_at->isFuture();
    }

    /**
     * Gerar novo QR Code dinâmico
     */
    public function generateNewQrCode(int $minutes = 5): void
    {
        $this->qr_code = Str::random(32);
        $this->qr_code_secret = Str::random(64);
        $this->qr_code_expires_at = now()->addMinutes($minutes);
        $this->save();
    }

    /**
     * Scope para parceiros ativos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
