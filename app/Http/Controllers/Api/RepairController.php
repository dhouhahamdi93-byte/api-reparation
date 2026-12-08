<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexRepairRequest;
use App\Http\Requests\StoreRepairRequest;
use App\Http\Requests\UpdateRepairRequest;
use App\Http\Resources\RepairResource;
use App\Models\Repair;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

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
     * Store a newly created repair owned by the authenticated user.
     */
    public function store(StoreRepairRequest $request): JsonResponse
    {
        $repair = Repair::create([
            ...$request->safe()->except('tags'),
            'user_id' => $request->user()->id,
        ]);

        $repair->tags()->sync($request->validated('tags', []));
        $repair->load(['user', 'category', 'tags']);

        return (new RepairResource($repair))->response()->setStatusCode(201);
    }

    /**
     * Display the given repair.
     */
    public function show(Repair $repair): RepairResource
    {
        $repair->load(['user', 'category', 'tags']);

        return new RepairResource($repair);
    }

    /**
     * Update the given repair.
     */
    public function update(UpdateRepairRequest $request, Repair $repair): RepairResource
    {
        $repair->update($request->safe()->except('tags'));

        $repair->tags()->sync($request->validated('tags', []));
        $repair->load(['user', 'category', 'tags']);

        return new RepairResource($repair);
    }

    /**
     * Delete the given repair.
     */
    public function destroy(Repair $repair): Response
    {
        Gate::authorize('delete', $repair);

        $repair->delete();

        return response()->noContent();
    }
}
