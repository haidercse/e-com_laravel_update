<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\V2\PurchaseHistoryMiniCollection;
use App\Http\Resources\V2\PurchaseHistoryCollection;
use App\Http\Resources\V2\PurchaseHistoryItemsCollection;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductStock;
use Illuminate\Http\Request;

class PurchaseHistoryController extends Controller
{
    public function index($id, Request $request)
    {
        $order_query = Order::query()->where('user_id', $id);

        if ($request->filled('payment_status')) {
            $order_query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('delivery_status')) {
            $delivery_status = $request->delivery_status;
            $order_query->where(function ($q) use ($delivery_status) {
                $q->where('delivery_status', $delivery_status)
                  ->orWhereIn("id", function ($subQuery) use ($delivery_status) {
                      $subQuery->select('order_id')
                          ->from('order_details')
                          ->where('delivery_status', $delivery_status);
                  });
            });
        }

        $perPage = (int) $request->get('per_page', 15);

        return new PurchaseHistoryMiniCollection(
            $order_query->with(['orderDetails', 'orderDetails.product'])->latest()->paginate($perPage)
        );
    }

    public function details($id)
    {
        $order_query = Order::with(['orderDetails', 'orderDetails.product', 'user'])->where('id', $id)->where('user_id', auth()->id());
        return new PurchaseHistoryCollection($order_query->get());
    }

    public function items($id)
    {
        if (!Order::where('id', $id)->where('user_id', auth()->id())->exists()) {
            return $this->notFound('Order not found');
        }
        $order_query = OrderDetail::with(['product'])->where('order_id', $id);
        return new PurchaseHistoryItemsCollection($order_query->get());
    }

    public function cancel($id, Request $request)
    {
        $userId = auth()->id();
        $order = Order::where('id', $id)->where('user_id', $userId)->first();

        if (!$order) {
            return response()->json([
                'result' => false,
                'message' => translate('Order not found')
            ], 404);
        }

        $firstDetail = $order->orderDetails->first();
        $deliveryStatus = $order->delivery_status ?: ($firstDetail ? $firstDetail->delivery_status : 'pending');

        if ($deliveryStatus !== 'pending' || $order->payment_status === 'paid') {
            return response()->json([
                'result' => false,
                'message' => translate('Only unpaid and pending orders can be cancelled.')
            ], 422);
        }

        foreach ($order->orderDetails as $orderDetail) {
            try {
                $product_stock = ProductStock::where('product_id', $orderDetail->product_id)
                    ->where('variant', $orderDetail->variation)
                    ->first();
                if ($product_stock != null) {
                    $product_stock->qty += $orderDetail->quantity;
                    $product_stock->save();
                }
            } catch (\Exception $e) {
            }
            $orderDetail->delivery_status = 'cancelled';
            $orderDetail->save();
        }

        $order->delivery_status = 'cancelled';
        $order->save();

        return response()->json([
            'result' => true,
            'message' => translate('Order has been cancelled successfully')
        ]);
    }
}
