<?php

namespace App\Http\Resources\V2;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PurchaseHistoryCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($data) {
                $dateFormatted = '';
                if (!empty($data->date)) {
                    try {
                        $dateFormatted = is_numeric($data->date)
                            ? Carbon::createFromTimestamp($data->date)->format('d-m-Y H:i A')
                            : Carbon::parse($data->date)->format('d-m-Y H:i A');
                    } catch (\Exception $e) {
                        $dateFormatted = $data->created_at ? $data->created_at->format('d-m-Y H:i A') : '';
                    }
                } elseif ($data->created_at) {
                    $dateFormatted = $data->created_at->format('d-m-Y H:i A');
                }

                $firstDetail = $data->orderDetails ? $data->orderDetails->first() : null;
                $deliveryStatus = $data->delivery_status ?: ($firstDetail ? $firstDetail->delivery_status : 'pending');

                $deliveryStatusString = match(strtolower($deliveryStatus)) {
                    'pending' => 'Order Placed',
                    'confirmed' => 'Confirmed',
                    'picked_up' => 'Picked Up',
                    'on_the_way', 'on_delivery' => 'On Delivery',
                    'delivered' => 'Delivered',
                    'cancelled' => 'Cancelled',
                    default => ucwords(str_replace('_', ' ', $deliveryStatus))
                };

                return [
                    'id' => $data->id,
                    'code' => $data->code,
                    'user_id' => (int) $data->user_id,
                    'customer_name' => $data->user ? $data->user->name : '',
                    'customer_email' => $data->user ? $data->user->email : '',
                    'shipping_address' => json_decode($data->shipping_address),
                    'payment_type' => ucwords(str_replace('_', ' ', $data->payment_type ?? '')),
                    'shipping_type' => $data->shipping_type,
                    'shipping_type_string' => $data->shipping_type != null ? ucwords(str_replace('_', ' ', $data->shipping_type)) : "Standard Delivery",
                    'payment_status' => $data->payment_status ?: 'unpaid',
                    'payment_status_string' => ucwords(str_replace('_', ' ', $data->payment_status ?: 'unpaid')),
                    'delivery_status' => $deliveryStatus,
                    'delivery_status_string' => $deliveryStatusString,
                    'grand_total' => format_price($data->grand_total),
                    'coupon_discount' => format_price($data->coupon_discount),
                    'shipping_cost' => format_price($data->orderDetails ? $data->orderDetails->sum('shipping_cost') : 0),
                    'subtotal' => format_price($data->orderDetails ? $data->orderDetails->sum('price') : 0),
                    'tax' => format_price($data->orderDetails ? $data->orderDetails->sum('tax') : 0),
                    'date' => $dateFormatted,
                    'tracking_code' => $data->tracking_code,
                    'can_cancel' => ($deliveryStatus === 'pending') && ($data->payment_status !== 'paid'),
                    'cancel_request' => $data->cancel_request == 1,
                    'manually_payable' => $data->manual_payment && $data->manual_payment_data == null,
                    'links' => [
                        'details' => ''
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
