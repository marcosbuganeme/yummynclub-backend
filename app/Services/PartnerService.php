<?php

namespace App\Services;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PartnerService
{
    /**
     * Listar parceiros com filtros
     */
    public function listPartners(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Partner::query()->active();

        // Filtro por categoria
        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        // Filtro por busca (nome ou descrição)
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        // Busca por geolocalização (raio em km)
        if (isset($filters['latitude']) && isset($filters['longitude']) && isset($filters['radius'])) {
            $latitude = $filters['latitude'];
            $longitude = $filters['longitude'];
            $radius = $filters['radius']; // em km

            // Fórmula de Haversine para calcular distância
            $query->selectRaw("*, (
                6371 * acos(
                    cos(radians(?))
                    * cos(radians(latitude))
                    * cos(radians(longitude) - radians(?))
                    + sin(radians(?))
                    * sin(radians(latitude))
                )
            ) AS distance", [$latitude, $longitude, $latitude])
                ->having('distance', '<=', $radius)
                ->orderBy('distance');
        } else {
            $query->orderBy('name');
        }

        return $query->paginate($perPage);
    }

    /**
     * Obter parceiro por ID
     */
    public function getPartnerById(int $id): ?Partner
    {
        return Partner::active()->find($id);
    }

    /**
     * Obter parceiro por slug
     */
    public function getPartnerBySlug(string $slug): ?Partner
    {
        return Partner::active()->where('slug', $slug)->first();
    }

    /**
     * Listar categorias disponíveis
     */
    public function getCategories(): array
    {
        return Partner::active()
            ->distinct()
            ->pluck('category')
            ->toArray();
    }
}

