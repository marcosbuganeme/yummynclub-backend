<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PusherBeamsAuthController extends Controller
{
    /**
     * Autenticar usuário para Pusher Beams
     * Este endpoint é chamado pelo SDK do Pusher Beams para obter um token de autenticação
     */
    public function authenticate(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Validar userId do query parameter
        $requestedUserId = $request->query('userId');
        if ($requestedUserId && $requestedUserId !== (string) $user->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        try {
            // Obter token do Pusher Beams
            $beamsToken = $this->generateBeamsToken($user);

            return response()->json($beamsToken);
        } catch (\Exception $e) {
            Log::error('Erro ao gerar token Pusher Beams', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Gerar token de autenticação do Pusher Beams
     * 
     * Requer o SDK do Pusher Push Notifications instalado:
     * composer require pusher/pusher-push-notifications
     */
    private function generateBeamsToken($user): array
    {
        $instanceId = config('services.pusher.beams_instance_id');
        $secretKey = config('services.pusher.beams_secret_key');

        // Se as credenciais não estiverem configuradas, retornar token dummy para desenvolvimento
        if (!$instanceId || !$secretKey) {
            Log::warning('Pusher Beams: Credenciais não configuradas. Usando token dummy para desenvolvimento.');
            return [
                'token' => 'dummy_token_' . $user->id . '_' . time(),
            ];
        }

        try {
            // Usar o SDK do Pusher Push Notifications para gerar o token real
            $beamsClient = new \Pusher\PushNotifications\PushNotifications([
                'instanceId' => $instanceId,
                'secretKey' => $secretKey,
            ]);

            $beamsToken = $beamsClient->generateToken((string) $user->id);

            return $beamsToken;
        } catch (\Exception $e) {
            Log::error('Pusher Beams: Erro ao gerar token', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            // Em caso de erro, retornar token dummy para não quebrar o fluxo
            return [
                'token' => 'dummy_token_' . $user->id . '_' . time(),
            ];
        }
    }
}

