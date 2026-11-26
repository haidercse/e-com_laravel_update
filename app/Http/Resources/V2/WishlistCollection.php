<?php

namespace App\Http\Resources\V2;

use Illuminate\Http\Resources\Json\ResourceCollection;

class WishlistCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function($data) {
                return [
                    'id' => (integer) $data->id,
                    'product' => [
                        'id' => $data->product->id,
                        'name' => $data->product->getTranslation('name'),
                        'slug' => $data->product->slug,
                        'thumbnail_image' => api_asset($data->product->thumbnail_img),
                        'base_price' => format_price(home_base_price($data->product, false)) ,
                        // Same price fields as product cards, for the wishlist page.
                        'main_price' => home_discounted_base_price($data->product),
                        'stroked_price' => home_base_price($data->product),
                        'has_discount' => home_base_price($data->product, false) != home_discounted_base_price($data->product, false),
                        'variant_product' => (bool) $data->product->variant_product,
                        'in_stock' => $data->product->stocks->sum('qty') > 0 || $data->product->digital == 1,
                        'rating' => (double) $data->product->rating,
                    ]
                ];
            })
        ];
    }

    public function with($request)
    {
        return [
            'success' => true,
            'status' => 200
        ];
    }
}
