<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateSubscriptionRequest;
use App\Models\Plan;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log as LaravelLog;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    /**
     * Listar assinaturas do usuário autenticado
     */
    public function index(Request $request): JsonResponse
    {
        $subscriptions = $request->user()->subscriptions()
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $subscriptions->map(function ($subscription) {
                return [
                    'id' => $subscription->id,
                    'stripe_id' => $subscription->stripe_id,
                    'stripe_status' => $subscription->stripe_status,
                    'stripe_price' => $subscription->stripe_price,
                    'quantity' => $subscription->quantity,
                    'trial_ends_at' => $subscription->trial_ends_at,
                    'ends_at' => $subscription->ends_at,
                    'created_at' => $subscription->created_at,
                ];
            }),
        ]);
    }

    /**
     * Criar nova assinatura
     */
    public function store(CreateSubscriptionRequest $request): JsonResponse
    {
        try {
            $plan = Plan::findOrFail($request->plan_id);

            // Verificar se o plano está ativo
            if (!$plan->is_active) {
                return response()->json([
                    'message' => 'Este plano não está disponível para assinatura.',
                ], 400);
            }

            $subscription = $this->subscriptionService->createSubscription(
                $request->user(),
                $plan,
                $request->payment_method_id
            );

            return response()->json([
                'message' => 'Assinatura criada com sucesso',
                'data' => [
                    'id' => $subscription->id,
                    'stripe_id' => $subscription->stripe_id,
                    'stripe_status' => $subscription->stripe_status,
                    'stripe_price' => $subscription->stripe_price,
                ],
            ], 201);
        } catch (\TypeError $e) {
            LaravelLog::error('Erro de tipo ao criar assinatura', [
                'error' => $e->getMessage(),
                'plan_id' => $request->plan_id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Erro ao processar assinatura. Verifique se o plano está configurado corretamente.',
                'error' => $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {
            LaravelLog::error('Erro ao criar assinatura', [
                'error' => $e->getMessage(),
                'plan_id' => $request->plan_id,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Cancelar assinatura
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            $subscription = $this->subscriptionService->cancelSubscription(
                $request->user(),
                $id
            );

            return response()->json([
                'message' => 'Assinatura cancelada com sucesso',
                'data' => [
                    'id' => $subscription->id,
                    'stripe_status' => $subscription->stripe_status,
                    'ends_at' => $subscription->ends_at,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Renovar assinatura cancelada
     */
    public function resume(Request $request, string $id): JsonResponse
    {
        try {
            $subscription = $this->subscriptionService->resumeSubscription(
                $request->user(),
                $id
            );

            return response()->json([
                'message' => 'Assinatura renovada com sucesso',
                'data' => [
                    'id' => $subscription->id,
                    'stripe_status' => $subscription->stripe_status,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Criar SetupIntent para checkout de assinatura
     */
    public function createSetupIntent(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'plan_id' => ['required', 'integer', 'exists:plans,id'],
            ]);

            // Garantir que o Stripe está configurado
            $stripeSecret = config('services.stripe.secret');
            if (!$stripeSecret) {
                return response()->json([
                    'error' => 'Stripe não está configurado. Verifique as variáveis de ambiente STRIPE_SECRET.',
                ], 500);
            }

            \Stripe\Stripe::setApiKey($stripeSecret);

            $plan = Plan::findOrFail($request->plan_id);
            $user = $request->user();

            // Verificar se o usuário já tem assinatura ativa
            $activeSubscription = $user->subscriptions()
                ->where('stripe_status', 'active')
                ->where('ends_at', '>', now())
                ->first();

            if ($activeSubscription) {
                return response()->json([
                    'error' => 'Usuário já possui uma assinatura ativa',
                ], 400);
            }

            // Garantir que o usuário tem um customer no Stripe
            if (!$user->stripe_id) {
                $user->createAsStripeCustomer();
            }

            // Criar SetupIntent usando Cashier
            $setupIntent = $user->createSetupIntent([
                'payment_method_types' => ['card'],
                'metadata' => [
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                ],
            ]);

            return response()->json([
                'client_secret' => $setupIntent->client_secret,
                'plan' => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'amount' => $plan->amount,
                    'currency' => $plan->currency,
                    'stripe_price_id' => $plan->stripe_price_id,
                ],
            ]);
        } catch (\Exception $e) {
            LaravelLog::error('Erro ao criar SetupIntent', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
