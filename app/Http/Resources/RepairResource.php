<?php

namespace App\Http\Resources;

use App\Models\Repair;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Repair
 */
class RepairResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'device' => $this->device,
            'price' => $this->price,
            'status' => $this->status,
            'is_available' => $this->is_available,
            'category' => $this->whenLoaded('category', fn () => new CategoryResource($this->category)),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'tags' => $this->whenLoaded('tags', fn () => TagResource::collection($this->tags)),
            'tags_count' => $this->whenCounted('tags'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
