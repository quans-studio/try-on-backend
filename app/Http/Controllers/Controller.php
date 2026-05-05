<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller as BaseController;
use Spatie\QueryBuilder\QueryBuilder as SpatieQueryBuilder;

abstract class Controller extends BaseController
{
    use AuthorizesRequests;

    public function success(JsonResource|array|null $data = [], ?string $message = null): JsonResponse
    {
        return response()->json([
            'message' => $message ?? __('api.base.success'),
            'data' => (object) $data,
        ]);
    }

    public function unprocessableEntity(JsonResource|array|null $data = [], ?string $message = null): JsonResponse
    {
        return response()->json([
            'message' => $message ?? __('api.base.unprocessable_entity'),
            'data' => (object) $data,
        ], 422);
    }

    public function paginatedSuccess(
        EloquentBuilder|QueryBuilder|SpatieQueryBuilder $builder,
        string $resourceClass,
        ?FormRequest $request = null,
        ?callable $itemsMeta = null,
    ): JsonResponse {
        $result = $builder->paginate(
            $request?->validated('per_page', 10) ?? 10,
            ['*'],
            null,
            $request?->validated('page', 1) ?? 1
        );

        return $this->success([
            'pagination' => [
                'page' => $result->currentPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
                'last_page' => $result->lastPage(),
            ],
            'items' => $resourceClass::collection($result->items()),
            'items_meta' => $itemsMeta ? $itemsMeta(collect($result->items())) : null,
        ]);
    }
}
