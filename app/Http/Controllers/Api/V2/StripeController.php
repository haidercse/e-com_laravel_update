<?php

namespace App\Http\Controllers\Api\V2;

use Illuminate\Support\Facades\Session;

use App\Models\CustomerPackage;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\WalletController;
use App\Models\CombinedOrder;
use Illuminate\Http\Request;
use Stripe\Exception\CardException;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class StripeController extends Controller
{
    public function stripe(Request $request)
    {
        $payment_type = $request->payment_type;
        $combined_order_id = $request->combined_order_id;
        $amount = $request->amount;
        $user_id = $request->user_id;
        return view('frontend.payment.stripe_app', compact('payment_type', 'combined_order_id', 'amount', 'user_id'));
    }

    public function create_checkout_session(Request $request)
    {
        $amount = 0;

        if ($request->payment_type == 'cart_payment') {
            $combined_order = CombinedOrder::find($request->combined_order_id);
            $amount = round($combined_order->grand_total * 100);
        } elseif ($request->payment_type == 'wallet_payment') {
            $amount = round($request->amount * 100);
        }


        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));

        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => \App\Models\Currency::findOrFail(\App\Models\BusinessSetting::where('type', 'system_default_currency')->first()->value)->code,
                        'product_data' => [
                            'name' => "Payment"
                        ],
                        'unit_amount' => $amount,
                    ],
                    'quantity' => 1,
                ]
            ],
            'mode' => 'payment',
            // Stripe replaces {CHECKOUT_SESSION_ID}; success() verifies that session
            // with Stripe instead of trusting the query string.
            'success_url' => route('api.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('api.stripe.cancel'),
            'metadata' => [
                'payment_type' => $request->payment_type,
                'combined_order_id' => $request->combined_order_id,
                'user_id' => $request->user_id,
            ],
        ]);

        return response()->json(['id' => $session->id, 'status' => 200]);
    }

    // Browser return from Stripe Checkout: verify the session, then send the
    // shopper back to the storefront with the outcome.
    public function success(Request $request)
    {
        $result = $this->completeSession($request->session_id);

        return redirect($this->storefrontUrl($result['result'] ? 'success' : 'failed', $result['message']));
    }

    // Same verification for API clients (e.g. the mobile app) that hold the session id.
    public function callback(Request $request)
    {
        return response()->json($this->completeSession($request->session_id));
    }

    public function cancel(Request $request)
    {
        return redirect($this->storefrontUrl('cancelled', translate("Payment is cancelled")));
    }

    private function completeSession($session_id)
    {
        if (!$session_id) {
            return ['result' => false, 'message' => translate("Payment is unsuccessful")];
        }

        try {
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            $session = \Stripe\Checkout\Session::retrieve($session_id);
        } catch (\Exception $e) {
            return ['result' => false, 'message' => translate("Payment is unsuccessful")];
        }

        if ($session->payment_status !== 'paid') {
            return ['result' => false, 'message' => translate("Payment is unsuccessful")];
        }

        $payment_type = $session->metadata->payment_type ?? null;
        $payment = json_encode(['status' => 'Success', 'session_id' => $session->id, 'payment_intent' => $session->payment_intent]);

        if ($payment_type == 'cart_payment') {
            $combined_order = CombinedOrder::find($session->metadata->combined_order_id ?? null);
            if (!$combined_order) {
                return ['result' => false, 'message' => translate("Order not found")];
            }
            // Reloading the success page must not mark the order paid twice.
            $already_paid = $combined_order->orders()->where('payment_status', 'paid')->exists();
            if (!$already_paid) {
                checkout_done($combined_order->id, $payment);
            }
        } elseif ($payment_type == 'wallet_payment') {
            $user_id = $session->metadata->user_id ?? null;
            $already_credited = \App\Models\Wallet::where('user_id', $user_id)
                ->where('payment_method', 'Stripe')
                ->where('payment_details', 'like', '%' . $session->id . '%')
                ->exists();
            if (!$already_credited) {
                // The amount comes from Stripe, not from the request.
                wallet_payment_done($user_id, $session->amount_total / 100, 'Stripe', $payment);
            }
        } else {
            return ['result' => false, 'message' => translate("Payment is unsuccessful")];
        }

        return ['result' => true, 'message' => translate("Payment is successful")];
    }

    private function storefrontUrl($status, $message)
    {
        return url('/order-confirmed') . '?' . http_build_query(['payment' => $status, 'message' => $message]);
    }
}
