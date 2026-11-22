<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // Many routes in routes/web.php sit in a plain 'auth' group that is shared by
    // admins, sellers and customers. These guards keep each action to its role.

    protected function isAdmin()
    {
        return Auth::check() && in_array(Auth::user()->user_type, ['admin', 'staff']);
    }

    protected function isSeller()
    {
        return Auth::check() && Auth::user()->user_type == 'seller';
    }

    protected function authorizeAdmin()
    {
        abort_unless($this->isAdmin(), 403);
    }

    protected function authorizeSellerOrAdmin()
    {
        abort_unless($this->isAdmin() || $this->isSeller(), 403);
    }

    // Admin, or the signed-in user owns the record.
    protected function authorizeOwner($ownerId)
    {
        abort_unless($this->isAdmin() || (Auth::check() && $ownerId == Auth::id()), 403);
    }

    // Admin, or a seller with at least one item in the order.
    protected function authorizeOrderSeller($order)
    {
        $sellerId = Auth::id();
        $isOrderSeller = $this->isSeller() && (
            $order->seller_id == $sellerId
            || $order->orderDetails->where('seller_id', $sellerId)->isNotEmpty()
        );

        abort_unless($this->isAdmin() || $isOrderSeller, 403);
    }
}
