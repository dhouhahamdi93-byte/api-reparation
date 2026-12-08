<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Display a paginated listing of categories with their repair count.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->withCount('repairs')
            ->orderBy('name')
            ->paginate(15);

        return CategoryResource::collection($categories);
    }

    /**
     * Display the given category.
     */
    public function show(Category $category): CategoryResource
    {
        $category->loadCount('repairs');

        return new CategoryResource($category);
    }
}
