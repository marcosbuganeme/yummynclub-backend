<?php

namespace App\Services;

use App\Events\SubscriptionCreated;
use App\Models\Plan;
use App\Models\User;
use Laravel\Cashier\Subscription;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\PaymentMethod;

class SubscriptionService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Criar assinatura para o usuário
     */
    public function createSubscription(User $user, Plan $plan, string $paymentMethodId): Subscription
    {
        // Verificar se o usuário já tem assinatura ativa
        $activeSubscription = $user->subscriptions()
            ->where('stripe_status', 'active')
            ->where('ends_at', '>', now())
            ->first();

        if ($activeSubscription) {
            throw new \Exception('Usuário já possui uma assinatura ativa');
        }

        // Criar Payment Method no Stripe se necessário
        $paymentMethod = PaymentMethod::retrieve($paymentMethodId);

        // Criar assinatura usando Cashier
        $subscription = $user->newSubscription('default', $plan->stripe_price_id)
            ->create($paymentMethodId);

        // Disparar evento de assinatura criada
        event(new SubscriptionCreated($user, [
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'stripe_status' => $subscription->stripe_status,
        ]));

        return $subscription;
    }

    /**
     * Cancelar assinatura
     */
    public function cancelSubscription(User $user, string $subscriptionId): Subscription
    {
        $subscription = $user->subscriptions()->find($subscriptionId);

        if (!$subscription) {
            throw new \Exception('Assinatura não encontrada');
        }

        $subscription->cancel();

        return $subscription;
    }

    /**
     * Renovar assinatura
     */
    public function resumeSubscription(User $user, string $subscriptionId): Subscription
    {
        $subscription = $user->subscriptions()->find($subscriptionId);

        if (!$subscription) {
            throw new \Exception('Assinatura não encontrada');
        }

        $subscription->resume();

        return $subscription;
    }

    /**
     * Verificar se usuário tem assinatura ativa
     */
    public function hasActiveSubscription(User $user): bool
    {
        return $user->subscriptions()
            ->where('stripe_status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->exists();
    }

    /**
     * Obter assinatura ativa do usuário
     */
    public function getActiveSubscription(User $user): ?Subscription
    {
        return $user->subscriptions()
            ->where('stripe_status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->first();
    }
}

