<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Partner;
use App\Models\Validation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Retornar estatísticas do dashboard administrativo
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'users' => [
                'total' => User::count(),
                'active' => User::whereNull('deleted_at')->count(),
                'by_role' => User::select('role', DB::raw('count(*) as count'))
                    ->groupBy('role')
                    ->get()
                    ->pluck('count', 'role'),
            ],
            'partners' => [
                'total' => Partner::count(),
                'active' => Partner::where('is_active', true)->count(),
                'inactive' => Partner::where('is_active', false)->count(),
            ],
            'subscriptions' => [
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
            ],
            'validations' => [
                'today' => Validation::whereDate('validated_at', today())->count(),
                'this_month' => Validation::whereMonth('validated_at', now()->month)
                    ->whereYear('validated_at', now()->year)
                    ->count(),
                'total' => Validation::count(),
                'success_rate' => Validation::count() > 0
                    ? round((Validation::where('status', 'success')->count() / Validation::count()) * 100, 2)
                    : 0,
            ],
            'revenue' => [
                'this_month' => $this->calculateMonthlyRevenue(),
                'total' => $this->calculateTotalRevenue(),
            ],
        ];

        return response()->json([
            'data' => $stats,
        ]);
    }

    /**
     * Calcular receita do mês atual
     */
    private function calculateMonthlyRevenue(): float
    {
        // Buscar assinaturas ativas do mês atual
        $subscriptions = DB::table('subscriptions')
            ->join('plans', 'subscriptions.stripe_price', '=', 'plans.stripe_price_id')
            ->where('subscriptions.stripe_status', 'active')
            ->whereMonth('subscriptions.created_at', now()->month)
            ->whereYear('subscriptions.created_at', now()->year)
            ->select('plans.amount')
            ->get();

        return $subscriptions->sum('amount') / 100; // Converter de centavos para reais
    }

    /**
     * Calcular receita total
     */
    private function calculateTotalRevenue(): float
    {
        $subscriptions = DB::table('subscriptions')
            ->join('plans', 'subscriptions.stripe_price', '=', 'plans.stripe_price_id')
            ->where('subscriptions.stripe_status', 'active')
            ->select('plans.amount')
            ->get();

        return $subscriptions->sum('amount') / 100; // Converter de centavos para reais
    }
}

