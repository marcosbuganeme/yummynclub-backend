<?php

namespace App\Services;

use App\Events\ValidationCreated;
use App\Models\Partner;
use App\Models\User;
use App\Models\Validation;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\DB;

class ValidationService
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    /**
     * Validar QR Code do parceiro
     */
    public function validateByQrCode(User $user, string $qrCode, ?string $ipAddress = null, ?string $userAgent = null): Validation
    {
        $partner = Partner::where('qr_code', $qrCode)
            ->where('is_active', true)
            ->first();

        if (!$partner) {
            throw new \Exception('QR Code inválido ou parceiro inativo');
        }

        // Verificar se QR Code está válido (não expirado)
        if (!$partner->isQrCodeValid()) {
            throw new \Exception('QR Code expirado');
        }

        // Verificar se usuário tem assinatura ativa
        if (!$this->subscriptionService->hasActiveSubscription($user)) {
            throw new \Exception('Usuário não possui assinatura ativa');
        }

        $subscription = $this->subscriptionService->getActiveSubscription($user);

        // Verificar regras de validação do parceiro
        $this->checkValidationRules($user, $partner);

        // Criar validação
        $validation = Validation::create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
            'subscription_id' => $subscription?->id,
            'validation_type' => 'qr_code',
            'validation_code' => $qrCode,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'status' => 'success',
            'validated_at' => now(),
        ]);

        // Disparar evento de validação criada
        event(new ValidationCreated($user, $partner, [
            'validation_id' => $validation->id,
            'validation_type' => 'qr_code',
            'status' => 'success',
        ]));

        return $validation;
    }

    /**
     * Validar código TOTP
     */
    public function validateByTotp(User $user, string $partnerId, string $totpCode, ?string $ipAddress = null, ?string $userAgent = null): Validation
    {
        $partner = Partner::where('id', $partnerId)
            ->where('is_active', true)
            ->first();

        if (!$partner) {
            throw new \Exception('Parceiro não encontrado ou inativo');
        }

        // Verificar código TOTP (implementar lógica de TOTP)
        // Por enquanto, vamos apenas validar se o código não está vazio
        if (empty($totpCode)) {
            throw new \Exception('Código TOTP inválido');
        }

        // Verificar se usuário tem assinatura ativa
        if (!$this->subscriptionService->hasActiveSubscription($user)) {
            throw new \Exception('Usuário não possui assinatura ativa');
        }

        $subscription = $this->subscriptionService->getActiveSubscription($user);

        // Verificar regras de validação do parceiro
        $this->checkValidationRules($user, $partner);

        // Criar validação
        $validation = Validation::create([
            'user_id' => $user->id,
            'partner_id' => $partner->id,
            'subscription_id' => $subscription?->id,
            'validation_type' => 'totp',
            'validation_code' => $totpCode,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'status' => 'success',
            'validated_at' => now(),
        ]);

        // Disparar evento de validação criada
        event(new ValidationCreated($user, $partner, [
            'validation_id' => $validation->id,
            'validation_type' => 'totp',
            'status' => 'success',
        ]));

        return $validation;
    }

    /**
     * Verificar regras de validação do parceiro
     */
    private function checkValidationRules(User $user, Partner $partner): void
    {
        $rules = $partner->validation_rules ?? [];

        // Verificar limite de validações por dia
        if (isset($rules['max_validations_per_day'])) {
            $todayValidations = Validation::where('user_id', $user->id)
                ->where('partner_id', $partner->id)
                ->whereDate('validated_at', today())
                ->count();

            if ($todayValidations >= $rules['max_validations_per_day']) {
                throw new \Exception('Limite de validações diárias atingido para este parceiro');
            }
        }

        // Verificar intervalo mínimo entre validações
        if (isset($rules['min_interval_minutes'])) {
            $lastValidation = Validation::where('user_id', $user->id)
                ->where('partner_id', $partner->id)
                ->orderBy('validated_at', 'desc')
                ->first();

            if ($lastValidation && $lastValidation->validated_at->diffInMinutes(now()) < $rules['min_interval_minutes']) {
                throw new \Exception('Aguarde antes de validar novamente neste parceiro');
            }
        }
    }
}
