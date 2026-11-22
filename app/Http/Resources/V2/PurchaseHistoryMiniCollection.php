<?php

namespace App\Http\Resources\V2;

use Carbon\Carbon;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PurchaseHistoryMiniCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function($data) {
                $dateFormatted = '';
                if (!empty($data->date)) {
                    try {
                        $dateFormatted = is_numeric($data->date)
                            ? Carbon::createFromTimestamp($data->date)->format('d-m-Y')
                            : Carbon::parse($data->date)->format('d-m-Y');
                    } catch (\Exception $e) {
                        $dateFormatted = $data->created_at ? $data->created_at->format('d-m-Y') : '';
                    }
                } elseif ($data->created_at) {
                    $dateFormatted = $data->created_at->format('d-m-Y');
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
                    'user_id' => intval($data->user_id),
                    'payment_type' => ucwords(str_replace('_', ' ', $data->payment_type ?? '')),
                    'payment_status' => $data->payment_status ?: 'unpaid',
                    'payment_status_string' => ucwords(str_replace('_', ' ', $data->payment_status ?: 'unpaid')),
                    'delivery_status' => $deliveryStatus,
                    'delivery_status_string' => $deliveryStatusString,
                    'grand_total' => format_price($data->grand_total),
                    'date' => $dateFormatted,
                    'can_cancel' => ($deliveryStatus === 'pending') && ($data->payment_status !== 'paid'),
                    'item_count' => $data->orderDetails ? $data->orderDetails->count() : 0,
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
