<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexRepairRequest;
use App\Http\Resources\RepairResource;
use App\Models\Repair;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RepairController extends Controller
{
    /**
     * Display a paginated listing of repairs.
     */
    public function index(IndexRepairRequest $request): AnonymousResourceCollection
    {
        $repairs = Repair::query()
            ->with(['user', 'category', 'tags'])
            ->when(
                $request->validated('category'),
                fn (Builder $query, string $slug) => $query->whereHas(
                    'category',
                    fn (Builder $categoryQuery) => $categoryQuery->where('slug', $slug),
                ),
            )
            ->latest()
            ->paginate(10);

        return RepairResource::collection($repairs);
    }

    /**
     * Display the given repair.
     */
    public function show(Repair $repair): RepairResource
    {
        $repair->load(['user', 'category', 'tags']);

        return new RepairResource($repair);
    }
}
