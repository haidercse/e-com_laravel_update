<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\CategoryCollection;
use App\Models\BusinessSetting;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{

    public function index($parent_id = 0)
    {
        if(request()->has('parent_id') && is_numeric (request()->get('parent_id'))){
          $parent_id = request()->get('parent_id');
        }
        
        return Cache::remember("app.categories-$parent_id", 86400, function() use ($parent_id){
            return new CategoryCollection(Category::where('parent_id', $parent_id)->get());
        });
    }

    // Whole category tree (category > sub > sub-sub) in one response, for the
    // storefront's category menu. One query; the tree is built in PHP.
    public function tree()
    {
        $tree = Cache::remember('app.category_tree', 86400, function () {
            $categories = Category::orderBy('order_level', 'desc')->orderBy('name')->get();
            $byParent = $categories->groupBy('parent_id');

            $build = function ($parentId) use (&$build, $byParent) {
                return ($byParent[$parentId] ?? collect())->map(fn ($category) => [
                    'id' => $category->id,
                    'name' => $category->getTranslation('name'),
                    'slug' => $category->slug,
                    'icon' => api_asset($category->icon),
                    'banner' => api_asset($category->banner),
                    'children' => $build($category->id),
                ])->values()->all();
            };

            return $build(0);
        });

        return response()->json(['data' => $tree, 'success' => true, 'status' => 200]);
    }

    public function featured()
    {
        return Cache::remember('app.featured_categories', 86400, function(){
            return new CategoryCollection(Category::where('featured', 1)->get());
        });
    }

    public function home()
    {
        return Cache::remember('app.home_categories', 86400, function(){
            return new CategoryCollection(Category::whereIn('id', json_decode(get_setting('home_categories')))->get());
        });
    }

    public function top()
    {   
        return Cache::remember('app.top_categories', 86400, function(){
            return new CategoryCollection(Category::whereIn('id', json_decode(get_setting('home_categories')))->limit(20)->get());
        });
    }
}
