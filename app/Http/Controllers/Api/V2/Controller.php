<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // Shop by id or slug: the storefront links to /shop/{slug}, older clients send the id.
    protected function resolveShop($key)
    {
        return \App\Models\Shop::where(is_numeric($key) ? 'id' : 'slug', $key)->firstOrFail();
    }

    // JSON response for a record that is missing or belongs to another user.
    // Both cases return the same 404 so record ids cannot be probed.
    protected function notFound($message = 'Not found')
    {
        return response()->json([
            'result' => false,
            'success' => false,
            'status' => 404,
            'message' => translate($message),
        ], 404);
    }
}
