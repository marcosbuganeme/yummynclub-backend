<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminSubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService
    ) {}

    /**
     * Listar todas as assinaturas com filtros e paginação
     */
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('subscriptions')
            ->join('users', 'subscriptions.user_id', '=', 'users.id')
            ->leftJoin('plans', 'subscriptions.stripe_price', '=', 'plans.stripe_price_id')
            ->select(
                'subscriptions.*',
                'users.name as user_name',
                'users.email as user_email',
                'plans.name as plan_name',
                'plans.amount as plan_amount'
            );

        // Filtro por status
        if ($request->has('status') && $request->status) {
            $query->where('subscriptions.stripe_status', $request->status);
        }

        // Filtro por usuário
        if ($request->has('user_id') && $request->user_id) {
            $query->where('subscriptions.user_id', $request->user_id);
        }

        // Filtro por plano
        if ($request->has('plan_id') && $request->plan_id) {
            $plan = DB::table('plans')->find($request->plan_id);
            if ($plan) {
                $query->where('subscriptions.stripe_price', $plan->stripe_price_id);
            }
        }

        // Filtro por data
        if ($request->has('date_from')) {
            $query->whereDate('subscriptions.created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('subscriptions.created_at', '<=', $request->date_to);
        }

        $perPage = $request->get('per_page', 15);
        $subscriptions = $query->orderBy('subscriptions.created_at', 'desc')->paginate($perPage);

        return response()->json([
            'data' => $subscriptions->items(),
            'meta' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page' => $subscriptions->lastPage(),
                'per_page' => $subscriptions->perPage(),
                'total' => $subscriptions->total(),
            ],
        ]);
    }

    /**
     * Detalhes de uma assinatura
     */
    public function show(string $id): JsonResponse
    {
        $subscription = DB::table('subscriptions')
            ->join('users', 'subscriptions.user_id', '=', 'users.id')
            ->leftJoin('plans', 'subscriptions.stripe_price', '=', 'plans.stripe_price_id')
            ->where('subscriptions.id', $id)
            ->select(
                'subscriptions.*',
                'users.name as user_name',
                'users.email as user_email',
                'plans.name as plan_name',
                'plans.amount as plan_amount',
                'plans.description as plan_description'
            )
            ->first();

        if (!$subscription) {
            return response()->json(['message' => 'Assinatura não encontrada.'], 404);
        }

        return response()->json(['data' => $subscription]);
    }

    /**
     * Cancelar assinatura (admin)
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $subscription = DB::table('subscriptions')->find($id);
            
            if (!$subscription) {
                return response()->json(['message' => 'Assinatura não encontrada.'], 404);
            }

            $user = \App\Models\User::find($subscription->user_id);
            $this->subscriptionService->cancelSubscription($user, $id);

            return response()->json([
                'message' => 'Assinatura cancelada com sucesso.',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Reativar assinatura cancelada
     */
    public function reactivate(string $id): JsonResponse
    {
        try {
            $subscription = DB::table('subscriptions')->find($id);
            
            if (!$subscription) {
                return response()->json(['message' => 'Assinatura não encontrada.'], 404);
            }

            $user = \App\Models\User::find($subscription->user_id);
            $subscription = $this->subscriptionService->resumeSubscription($user, $id);

            return response()->json([
                'message' => 'Assinatura reativada com sucesso.',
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
     * Estatísticas de assinaturas
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => DB::table('subscriptions')->count(),
            'active' => DB::table('subscriptions')
                ->where('stripe_status', 'active')
                ->where(function ($query) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>', now());
                })
                ->count(),
            'canceled' => DB::table('subscriptions')
                ->where('stripe_status', 'canceled')
                ->count(),
            'this_month' => DB::table('subscriptions')
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'revenue_this_month' => $this->calculateMonthlyRevenue(),
        ];

        return response()->json(['data' => $stats]);
    }

    /**
     * Calcular receita mensal
     */
    private function calculateMonthlyRevenue(): float
    {
        $subscriptions = DB::table('subscriptions')
            ->join('plans', 'subscriptions.stripe_price', '=', 'plans.stripe_price_id')
            ->where('subscriptions.stripe_status', 'active')
            ->whereMonth('subscriptions.created_at', now()->month)
            ->whereYear('subscriptions.created_at', now()->year)
            ->select('plans.amount')
            ->get();

        return $subscriptions->sum('amount') / 100;
    }
}

