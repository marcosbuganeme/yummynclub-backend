<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Events\PartnerStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CreatePartnerRequest;
use App\Http\Requests\Api\V1\Admin\UpdatePartnerRequest;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminPartnerController extends Controller
{
    /**
     * Listar parceiros com filtros e paginação
     */
    public function index(Request $request): JsonResponse
    {
        $query = Partner::query();

        // Filtro por busca (nome ou email)
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtro por categoria
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        // Filtro por status (ativo/inativo baseado em is_active)
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        // Filtro por data de cadastro
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Paginação
        $perPage = $request->get('per_page', 15);
        $partners = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'data' => $partners->items(),
            'meta' => [
                'current_page' => $partners->currentPage(),
                'last_page' => $partners->lastPage(),
                'per_page' => $partners->perPage(),
                'total' => $partners->total(),
            ],
        ]);
    }

    /**
     * Detalhes de um parceiro
     */
    public function show(string $id): JsonResponse
    {
        $partner = Partner::with(['validations'])->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'slug' => $partner->slug,
                'email' => $partner->email,
                'phone' => $partner->phone,
                'category' => $partner->category,
                'address' => $partner->address,
                'latitude' => $partner->latitude,
                'longitude' => $partner->longitude,
                'description' => $partner->description,
                'is_active' => $partner->is_active,
                'qr_code' => $partner->qr_code,
                'qr_code_expires_at' => $partner->qr_code_expires_at,
                'validation_rules' => $partner->validation_rules,
                'logo_url' => $partner->logo_url,
                'created_at' => $partner->created_at,
                'updated_at' => $partner->updated_at,
                'validations_count' => $partner->validations()->count(),
            ],
        ]);
    }

    /**
     * Criar novo parceiro
     */
    public function store(CreatePartnerRequest $request): JsonResponse
    {
        $partner = Partner::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'email' => $request->email,
            'phone' => $request->phone,
            'category' => $request->category,
            'address' => $request->address ?? $request->formatted_address,
            // Campos detalhados de endereço
            'street' => $request->street,
            'street_number' => $request->street_number ?? $request->input('number'),
            'neighborhood' => $request->neighborhood,
            'city' => $request->city,
            'state' => $request->state,
            'postal_code' => $request->postal_code ?? $request->input('zip_code'),
            'complement' => $request->complement,
            'reference_points' => $request->reference_points,
            'formatted_address' => $request->formatted_address,
            'place_id' => $request->place_id,
            'address_components' => $request->address_components,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'description' => $request->description,
            'is_active' => $request->status === 'active' ?? true,
            'qr_code' => Str::random(32),
            'qr_code_secret' => Str::random(64),
        ]);

        return response()->json([
            'message' => 'Parceiro criado com sucesso.',
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'email' => $partner->email,
                'category' => $partner->category,
                'is_active' => $partner->is_active,
                'created_at' => $partner->created_at,
            ],
        ], 201);
    }

    /**
     * Atualizar parceiro
     */
    public function update(UpdatePartnerRequest $request, string $id): JsonResponse
    {
        $partner = Partner::findOrFail($id);

        $updateData = $request->only([
            'name', 'email', 'phone', 'category', 'description',
            'address', 'latitude', 'longitude',
            // Campos detalhados de endereço
            'street', 'neighborhood', 'city', 'state', 'complement',
            'reference_points', 'formatted_address', 'place_id', 'address_components',
        ]);

        // Mapear campos alternativos do frontend
        if ($request->has('number') && !$request->has('street_number')) {
            $updateData['street_number'] = $request->input('number');
        } elseif ($request->has('street_number')) {
            $updateData['street_number'] = $request->street_number;
        }

        if ($request->has('zip_code') && !$request->has('postal_code')) {
            $updateData['postal_code'] = $request->input('zip_code');
        } elseif ($request->has('postal_code')) {
            $updateData['postal_code'] = $request->postal_code;
        }

        // Usar formatted_address como address se address não foi fornecido
        if (!isset($updateData['address']) && $request->has('formatted_address')) {
            $updateData['address'] = $request->formatted_address;
        }
        
        // Atualizar slug se o nome mudou
        if ($request->has('name') && $request->name !== $partner->name) {
            $updateData['slug'] = Str::slug($request->name);
        }

        // Atualizar status (is_active)
        if ($request->has('status')) {
            $updateData['is_active'] = $request->status === 'active';
        }

        $partner->update($updateData);

        return response()->json([
            'message' => 'Parceiro atualizado com sucesso.',
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'email' => $partner->email,
                'category' => $partner->category,
                'is_active' => $partner->is_active,
                'updated_at' => $partner->updated_at,
            ],
        ]);
    }

    /**
     * Deletar parceiro
     */
    public function destroy(string $id): JsonResponse
    {
        $partner = Partner::findOrFail($id);
        $partner->delete();

        return response()->json([
            'message' => 'Parceiro deletado com sucesso.',
        ]);
    }

    /**
     * Ativar/Desativar parceiro
     */
    public function toggleStatus(string $id): JsonResponse
    {
        $partner = Partner::findOrFail($id);
        $partner->is_active = !$partner->is_active;
        $partner->save();

        // Disparar evento de mudança de status
        event(new PartnerStatusChanged($partner, $partner->is_active));

        $message = $partner->is_active ? 'Parceiro ativado com sucesso.' : 'Parceiro desativado com sucesso.';

        return response()->json([
            'message' => $message,
            'data' => [
                'id' => $partner->id,
                'is_active' => $partner->is_active,
            ],
        ]);
    }

    /**
     * Regenerar QR Code do parceiro
     */
    public function regenerateQrCode(string $id): JsonResponse
    {
        $partner = Partner::findOrFail($id);
        $partner->generateNewQrCode();

        return response()->json([
            'message' => 'QR Code regenerado com sucesso.',
            'data' => [
                'id' => $partner->id,
                'qr_code' => $partner->qr_code,
                'qr_code_expires_at' => $partner->qr_code_expires_at,
            ],
        ]);
    }
}

