<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\ClubPoint;
use App\Http\Resources\V2\RefundRequestCollection;
use App\Models\OrderDetail;
use App\Models\RefundRequest;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;

class RefundRequestController extends Controller
{

    public function get_list($id)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('refund_requests')) {
            return response()->json([
                'data' => [],
                'success' => true,
                'status' => 200
            ]);
        }

        $refunds = RefundRequest::where('user_id', $id)->latest()->paginate(10);

        return new RefundRequestCollection($refunds);
    }

    public function send(Request $request)
    {
        // Refunds are provided by the refund addon; its table may not be installed.
        if (!\Illuminate\Support\Facades\Schema::hasTable('refund_requests')) {
            return response()->json([
                'success' => false,
                'message' => translate('Refund requests are not available')
            ]);
        }

        $order_detail = OrderDetail::where('id', $request->id)->first();
        if (!$order_detail) {
            return response()->json([
                'success' => false,
                'message' => translate('Order item not found')
            ]);
        }
        $refund = new RefundRequest;
        $refund->user_id = $request->user_id;
        $refund->order_id = $order_detail->order_id;
        $refund->order_detail_id = $order_detail->id;
        $refund->seller_id = $order_detail->seller_id;
        $refund->seller_approval = 0;
        $refund->reason = $request->reason;
        $refund->admin_approval = 0;
        $refund->admin_seen = 0;
        $refund->refund_amount = $order_detail->price + $order_detail->tax;
        $refund->refund_status = 0;
        $refund->save();

        return response()->json([
            'success' => true,
            'message' => translate('Request Sent')
        ]);


    }
}
