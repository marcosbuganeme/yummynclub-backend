<?php

namespace App\Services;

use App\Events\SubscriptionCreated;
use App\Models\Plan;
use App\Models\User;
use Laravel\Cashier\Subscription;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\PaymentMethod;
use Stripe\Price;
use Stripe\Product;

class SubscriptionService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Criar ou obter Stripe Price para o plano
     */
    private function ensureStripePrice(Plan $plan): string
    {
        // Se já tem stripe_price_id, retornar
        if ($plan->stripe_price_id) {
            return $plan->stripe_price_id;
        }

        // Criar Product no Stripe se não existir
        if (!$plan->stripe_product_id) {
            $product = Product::create([
                'name' => $plan->name,
                'description' => $plan->description ?? "Plano {$plan->name}",
                'metadata' => [
                    'plan_id' => $plan->id,
                ],
            ]);

            $plan->stripe_product_id = $product->id;
        }

        // Criar Price no Stripe
        $price = Price::create([
            'product' => $plan->stripe_product_id,
            'unit_amount' => (int)($plan->amount * 100), // Converter para centavos
            'currency' => strtolower($plan->currency),
            'recurring' => [
                'interval' => $plan->interval,
                'interval_count' => $plan->interval_count,
            ],
            'metadata' => [
                'plan_id' => $plan->id,
            ],
        ]);

        // Salvar stripe_price_id no plano
        $plan->stripe_price_id = $price->id;
        $plan->save();

        return $price->id;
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

        // Garantir que o plano tem stripe_price_id (criar se necessário)
        $stripePriceId = $this->ensureStripePrice($plan);

        if (!$stripePriceId) {
            throw new \Exception('Não foi possível criar o preço no Stripe para este plano');
        }

        // Verificar se o usuário tem customer no Stripe
        if (!$user->stripe_id) {
            $user->createAsStripeCustomer();
        }

        // Criar Payment Method no Stripe se necessário
        $paymentMethod = PaymentMethod::retrieve($paymentMethodId);

        // Criar assinatura usando Cashier
        $subscription = $user->newSubscription('default', $stripePriceId)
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

