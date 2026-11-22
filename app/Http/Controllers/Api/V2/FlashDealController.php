<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\FlashDealCollection;
use App\Http\Resources\V2\ProductCollection;
use App\Http\Resources\V2\ProductMiniCollection;
use App\Models\FlashDeal;
use App\Models\Product;

class FlashDealController extends Controller
{
    public function index()
    {
        $flash_deals = FlashDeal::where('status', 1)->where('start_date', '<=', strtotime(date('d-m-Y')))->where('end_date', '>=', strtotime(date('d-m-Y')))->get();
        return new FlashDealCollection($flash_deals);
    }

    public function products($id){
        $flash_deal = FlashDeal::find($id);
        if (!$flash_deal) {
            return response()->json([
                'success' => false,
                'status' => 404,
                'message' => translate('Flash deal not found'),
            ], 404);
        }

        $products = collect();
        foreach ($flash_deal->flash_deal_products as $flash_deal_product) {
            $product = Product::find($flash_deal_product->product_id);
            if ($product) {
                $products->push($product);
            }
        }

        return new ProductMiniCollection($products);
    }
}
