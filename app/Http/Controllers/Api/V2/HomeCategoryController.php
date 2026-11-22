<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\HomeCategoryCollection;
use App\Models\HomeCategory;

class HomeCategoryController extends Controller
{
    public function index()
    {
        $home_categories = HomeCategory::with('category')
            ->where('status', 1)
            ->get()
            ->filter(fn ($home_category) => $home_category->category !== null)
            ->values();

        return new HomeCategoryCollection($home_categories);
    }
}
