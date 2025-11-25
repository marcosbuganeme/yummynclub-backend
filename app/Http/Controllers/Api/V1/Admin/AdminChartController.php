<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Plan;
use App\Models\User;
use App\Models\Validation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Subscription;

class AdminChartController extends Controller
{
    /**
     * Gráfico de receita ao longo do tempo
     */
    public function revenueChart(Request $request): JsonResponse
    {
        $period = $request->get('period', '3m'); // 3m, 6m, 12m
        
        $months = match ($period) {
            '3m' => 3,
            '6m' => 6,
            '12m' => 12,
            default => 3,
        };

        $startDate = now()->subMonths($months)->startOfMonth();

        // Buscar assinaturas ativas e calcular receita por mês
        $subscriptions = Subscription::where('stripe_status', 'active')
            ->where('created_at', '>=', $startDate)
            ->get();

        // Agrupar por mês e calcular receita
        $revenueByMonth = [];
        foreach ($subscriptions as $subscription) {
            $month = \Carbon\Carbon::parse($subscription->created_at)->format('Y-m');
            if (!isset($revenueByMonth[$month])) {
                $revenueByMonth[$month] = 0;
            }
            
            // Buscar plano relacionado
            $plan = Plan::where('stripe_price_id', $subscription->stripe_price)->first();
            if ($plan) {
                $revenueByMonth[$month] += ($plan->amount * ($subscription->quantity ?? 1)) / 100;
            }
        }

        // Converter para formato de gráfico
        $revenue = collect($revenueByMonth)
            ->map(function ($value, $month) {
                return [
                    'name' => \Carbon\Carbon::parse($month)->format('M/Y'),
                    'value' => round($value, 2),
                ];
            })
            ->sortBy('name')
            ->values();

        return response()->json([
            'data' => $revenue,
        ]);
    }

    /**
     * Gráfico de distribuição de assinaturas
     */
    public function subscriptionsChart(): JsonResponse
    {
        $subscriptions = Subscription::select('stripe_status', DB::raw('count(*) as count'))
            ->groupBy('stripe_status')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => ucfirst($item->stripe_status),
                    'value' => $item->count,
                ];
            });

        return response()->json([
            'data' => $subscriptions,
        ]);
    }

    /**
     * Gráfico de validações ao longo do tempo
     */
    public function validationsChart(Request $request): JsonResponse
    {
        $period = $request->get('period', '1m');
        
        $days = match ($period) {
            '1m' => 30,
            '3m' => 90,
            '6m' => 180,
            default => 30,
        };

        $startDate = now()->subDays($days);

        $validations = Validation::where('created_at', '>=', $startDate)
            ->select(
                DB::raw("DATE_TRUNC('day', created_at) as day"),
                DB::raw('count(*) as count')
            )
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => \Carbon\Carbon::parse($item->day)->format('d/M'),
                    'value' => $item->count,
                ];
            });

        return response()->json([
            'data' => $validations,
        ]);
    }

    /**
     * Gráfico de crescimento de usuários
     */
    public function usersGrowth(Request $request): JsonResponse
    {
        $period = $request->get('period', '6m');
        
        $months = match ($period) {
            '3m' => 3,
            '6m' => 6,
            '12m' => 12,
            default => 6,
        };

        $startDate = now()->subMonths($months)->startOfMonth();

        $users = User::where('created_at', '>=', $startDate)
            ->select(
                DB::raw("DATE_TRUNC('month', created_at) as month"),
                DB::raw('count(*) as count')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => \Carbon\Carbon::parse($item->month)->format('M/Y'),
                    'value' => $item->count,
                ];
            });

        return response()->json([
            'data' => $users,
        ]);
    }

    /**
     * Top 10 parceiros por validações
     */
    public function topPartnersChart(): JsonResponse
    {
        $partners = Validation::select('partner_id', DB::raw('count(*) as count'))
            ->groupBy('partner_id')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $partner = Partner::find($item->partner_id);
                return [
                    'name' => $partner?->name ?? 'Desconhecido',
                    'value' => $item->count,
                ];
            });

        return response()->json([
            'data' => $partners,
        ]);
    }
}
