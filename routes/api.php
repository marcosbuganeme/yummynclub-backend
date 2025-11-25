<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->group(function () {
    // Webhook do Stripe (sem autenticação, mas com validação de assinatura)
    Route::post('/webhooks/stripe', [App\Http\Controllers\Api\V1\WebhookController::class, 'handleWebhook']);

    // Rotas públicas de autenticação
    Route::prefix('auth')->group(function () {
        Route::post('/register', [App\Http\Controllers\Api\V1\Auth\RegisterController::class, 'register']);
        Route::post('/login', [App\Http\Controllers\Api\V1\Auth\LoginController::class, 'login']);
    });

    // Rotas protegidas
    Route::middleware('auth:sanctum')->group(function () {
        // Autenticação
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [App\Http\Controllers\Api\V1\Auth\LogoutController::class, 'logout']);
            Route::get('/me', function (Request $request) {
                return $request->user();
            });
        });

        // Planos
        Route::get('/plans', [App\Http\Controllers\Api\V1\PlanController::class, 'index']);

        // Assinaturas
        Route::prefix('subscriptions')->group(function () {
            Route::get('/', [App\Http\Controllers\Api\V1\SubscriptionController::class, 'index']);
            Route::post('/setup-intent', [App\Http\Controllers\Api\V1\SubscriptionController::class, 'createSetupIntent']);
            Route::post('/', [App\Http\Controllers\Api\V1\SubscriptionController::class, 'store']);
            Route::delete('/{id}', [App\Http\Controllers\Api\V1\SubscriptionController::class, 'destroy']);
            Route::post('/{id}/resume', [App\Http\Controllers\Api\V1\SubscriptionController::class, 'resume']);
        });

        // Parceiros
        Route::prefix('partners')->group(function () {
            Route::get('/categories', [App\Http\Controllers\Api\V1\PartnerController::class, 'categories']);
            Route::get('/me', [App\Http\Controllers\Api\V1\PartnerController::class, 'me']);
            Route::get('/', [App\Http\Controllers\Api\V1\PartnerController::class, 'index']);
            Route::get('/{id}', [App\Http\Controllers\Api\V1\PartnerController::class, 'show']);
        });

        // Validações
        Route::prefix('validations')->group(function () {
            Route::post('/', [App\Http\Controllers\Api\V1\ValidationController::class, 'store']);
            Route::get('/', [App\Http\Controllers\Api\V1\ValidationController::class, 'index']);
        });

        // Verificações
        Route::prefix('verifications')->group(function () {
            Route::post('/send-code', [App\Http\Controllers\Api\V1\VerificationController::class, 'sendCode']);
            Route::post('/verify-email', [App\Http\Controllers\Api\V1\VerificationController::class, 'verifyEmail']);
            Route::post('/verify-phone', [App\Http\Controllers\Api\V1\VerificationController::class, 'verifyPhone']);
        });

        // Notificações
        Route::prefix('notifications')->group(function () {
            Route::get('/', [App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
            Route::get('/unread-count', [App\Http\Controllers\Api\V1\NotificationController::class, 'unreadCount']);
            Route::get('/{id}', [App\Http\Controllers\Api\V1\NotificationController::class, 'show']);
            Route::put('/{id}/read', [App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead']);
            Route::put('/read-all', [App\Http\Controllers\Api\V1\NotificationController::class, 'markAllAsRead']);
        });

        // Pusher Beams Authentication
        Route::post('/pusher/beams-auth', [App\Http\Controllers\Api\V1\PusherBeamsAuthController::class, 'authenticate']);

        // Rotas administrativas (apenas para admins)
        Route::middleware('admin')->prefix('admin')->group(function () {
            // Dashboard Admin
            Route::get('/dashboard/stats', [App\Http\Controllers\Api\V1\Admin\AdminDashboardController::class, 'stats']);
            
            // Charts Admin
            Route::prefix('charts')->group(function () {
                Route::get('/revenue', [App\Http\Controllers\Api\V1\Admin\AdminChartController::class, 'revenueChart']);
                Route::get('/subscriptions', [App\Http\Controllers\Api\V1\Admin\AdminChartController::class, 'subscriptionsChart']);
                Route::get('/validations', [App\Http\Controllers\Api\V1\Admin\AdminChartController::class, 'validationsChart']);
                Route::get('/users-growth', [App\Http\Controllers\Api\V1\Admin\AdminChartController::class, 'usersGrowth']);
                Route::get('/top-partners', [App\Http\Controllers\Api\V1\Admin\AdminChartController::class, 'topPartnersChart']);
            });

            // Usuários Admin
            Route::prefix('users')->group(function () {
                Route::get('/', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'index']);
                Route::get('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'show']);
                Route::post('/', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'store']);
                Route::put('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'update']);
                Route::delete('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'destroy']);
                Route::post('/{id}/toggle-status', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'toggleStatus']);
                Route::post('/{id}/reset-password', [App\Http\Controllers\Api\V1\Admin\AdminUserController::class, 'resetPassword']);
            });

            // Parceiros Admin
            Route::prefix('partners')->group(function () {
                Route::get('/', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'index']);
                Route::get('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'show']);
                Route::post('/', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'store']);
                Route::put('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'update']);
                Route::delete('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'destroy']);
                Route::post('/{id}/toggle-status', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'toggleStatus']);
                Route::post('/{id}/regenerate-qr-code', [App\Http\Controllers\Api\V1\Admin\AdminPartnerController::class, 'regenerateQrCode']);
            });

            // Assinaturas Admin
            Route::prefix('subscriptions')->group(function () {
                Route::get('/', [App\Http\Controllers\Api\V1\Admin\AdminSubscriptionController::class, 'index']);
                Route::get('/stats', [App\Http\Controllers\Api\V1\Admin\AdminSubscriptionController::class, 'stats']);
                Route::get('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminSubscriptionController::class, 'show']);
                Route::delete('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminSubscriptionController::class, 'destroy']);
                Route::post('/{id}/reactivate', [App\Http\Controllers\Api\V1\Admin\AdminSubscriptionController::class, 'reactivate']);
            });

            // Validações Admin
            Route::prefix('validations')->group(function () {
                Route::get('/', [App\Http\Controllers\Api\V1\Admin\AdminValidationController::class, 'index']);
                Route::get('/stats', [App\Http\Controllers\Api\V1\Admin\AdminValidationController::class, 'stats']);
                Route::get('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminValidationController::class, 'show']);
            });

            // Planos Admin
            Route::prefix('plans')->group(function () {
                Route::get('/', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'index']);
                Route::get('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'show']);
                Route::post('/', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'store']);
                Route::put('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'update']);
                Route::delete('/{id}', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'destroy']);
                Route::post('/{id}/toggle-status', [App\Http\Controllers\Api\V1\Admin\AdminPlanController::class, 'toggleStatus']);
            });
        });
    });
});

