<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\BusinessSetting;
use App\Models\Cart;
use App\Models\PickupPoint;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function options($user_id)
    {
        if ((int) $user_id !== (int) auth()->id()) {
            abort(403);
        }

        $carts = Cart::where('user_id', auth()->id())->get();
        $pickupEnabled = (int) BusinessSetting::where('type', 'pickup_point')->value('value') === 1;
        $adminId = User::where('user_type', 'admin')->value('id');
        $groups = [];

        foreach ($carts->groupBy('owner_id') as $ownerId => $items) {
            $isAdmin = (int) $ownerId === (int) $adminId;
            $shop = $isAdmin ? null : Shop::where('user_id', $ownerId)->first();
            $pickupIds = [];

            if ($pickupEnabled && $isAdmin) {
                $pickupIds = PickupPoint::where('pick_up_status', 1)->pluck('id')->all();
            } elseif ($pickupEnabled && $shop) {
                $configuredPickupIds = json_decode($shop->pick_up_point_id, true);
                if (is_array($configuredPickupIds)) {
                    $pickupIds = $configuredPickupIds;
                }
            }

            $pickupPoints = $pickupIds
                ? PickupPoint::where('pick_up_status', 1)->whereIn('id', $pickupIds)->get()
                : collect();

            $groups[] = [
                'owner_id' => (int) $ownerId,
                'name' => $isAdmin ? get_setting('site_name') : optional($shop)->name,
                'shipping_type' => $items->first()->shipping_type ?: 'home_delivery',
                'pickup_point' => $items->first()->pickup_point,
                'pickup_available' => $pickupPoints->isNotEmpty(),
                'pickup_points' => $pickupPoints->map(function ($point) {
                    return [
                        'id' => (int) $point->id,
                        'name' => $point->getTranslation('name'),
                        'address' => $point->getTranslation('address'),
                        'phone' => $point->phone,
                    ];
                })->values(),
            ];
        }

        return response()->json($groups);
    }

    public function shipping_cost(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'address_id' => 'required|integer',
            'shipping_types' => 'sometimes|array',
            'shipping_types.*' => 'required|in:home_delivery,pickup_point',
            'pickup_points' => 'sometimes|array',
            'pickup_points.*' => 'required|integer',
        ]);

        if ((int) $validated['user_id'] !== (int) auth()->id()) {
            abort(403);
        }

        $address = \App\Models\Address::where('id', $validated['address_id'])
            ->where('user_id', auth()->id())
            ->firstOrFail();
        $carts = Cart::where('user_id', auth()->id())->get();
        $pickupEnabled = (int) BusinessSetting::where('type', 'pickup_point')->value('value') === 1;
        $shippingSelections = [];

        foreach ($carts as $cartItem) {
            $ownerId = (int) $cartItem->owner_id;
            $shippingType = $validated['shipping_types'][$ownerId] ?? $cartItem->shipping_type;
            $shippingType = $shippingType ?: 'home_delivery';
            $pickupPointId = $validated['pickup_points'][$ownerId] ?? null;

            if ($shippingType === 'pickup_point'
                && (!$pickupEnabled || !$pickupPointId || !$this->pickupPointIsAvailable($ownerId, $pickupPointId))) {
                return response()->json([
                    'result' => false,
                    'message' => translate('Choose a valid pickup point for each seller.'),
                ], 422);
            }

            $shippingSelections[$ownerId] = [
                'shipping_type' => $shippingType,
                'pickup_point' => $shippingType === 'pickup_point' ? $pickupPointId : null,
            ];
        }

        foreach ($carts as $cartItem) {
            $selection = $shippingSelections[(int) $cartItem->owner_id];
            $cartItem->address_id = $address->id;
            $cartItem->shipping_type = $selection['shipping_type'];
            $cartItem->pickup_point = $selection['pickup_point'];

            if ($selection['shipping_type'] === 'pickup_point') {
                $cartItem->shipping_cost = 0;
            }
            $cartItem->save();
        }

        $carts = Cart::where('user_id', auth()->id())->get();
        foreach ($carts as $key => $cartItem) {
            if ($cartItem->shipping_type === 'home_delivery') {
                $cartItem->shipping_cost = getShippingCost($carts, $key);
                $cartItem->save();
            }
        }

        $total_shipping_cost = Cart::where('user_id', auth()->id())->sum('shipping_cost');

        return response()->json(['result' => true, 'shipping_type' => get_setting('shipping_type'), 'value' => convert_price($total_shipping_cost), 'value_string' => format_price($total_shipping_cost)], 200);
    }

    private function pickupPointIsAvailable($ownerId, $pickupPointId)
    {
        $adminId = User::where('user_type', 'admin')->value('id');
        $query = PickupPoint::where('id', $pickupPointId)->where('pick_up_status', 1);

        if ((int) $ownerId === (int) $adminId) {
            return $query->exists();
        }

        $shop = Shop::where('user_id', $ownerId)->first();
        $pickupIds = $shop ? json_decode($shop->pick_up_point_id, true) : [];

        return is_array($pickupIds)
            && in_array((int) $pickupPointId, array_map('intval', $pickupIds), true)
            && $query->exists();
    }
}
