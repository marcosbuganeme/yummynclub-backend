<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasApiTokens, Billable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'email_verified_at',
        'phone_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relacionamento com assinaturas (via Cashier)
     */
    public function subscriptions()
    {
        return $this->hasMany(\Laravel\Cashier\Subscription::class, $this->getForeignKey());
    }

    /**
     * Relacionamento com validações
     */
    public function validations()
    {
        return $this->hasMany(Validation::class);
    }

    /**
     * Relacionamento com notificações
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Relacionamento com verificações de email
     */
    public function emailVerifications()
    {
        return $this->hasMany(EmailVerification::class);
    }

    /**
     * Relacionamento com verificações de telefone
     */
    public function phoneVerifications()
    {
        return $this->hasMany(PhoneVerification::class);
    }

    /**
     * Verificar se o usuário tem assinatura ativa
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()
            ->where('stripe_status', 'active')
            ->where('ends_at', '>', now())
            ->exists();
    }

    /**
     * Scope para usuários ativos
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Scope para usuários verificados
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at')
            ->whereNotNull('phone_verified_at');
    }
}
