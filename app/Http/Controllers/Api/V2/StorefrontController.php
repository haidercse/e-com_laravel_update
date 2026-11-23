<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\Blog;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use Illuminate\Http\Request;

/**
 * Public storefront content for the Vue app that previously only existed as
 * Blade pages: blog, coupons, custom pages and order tracking.
 */
class StorefrontController extends Controller
{
    public function blogs(Request $request)
    {
        $blogs = Blog::where('status', 1)->latest();

        if ($request->filled('search')) {
            $blogs->where('title', 'like', '%' . $request->search . '%');
        }

        $blogs = $blogs->paginate(12);

        return response()->json([
            'data' => $blogs->getCollection()->map(fn ($blog) => $this->blogSummary($blog)),
            'meta' => $this->meta($blogs),
            'success' => true,
            'status' => 200,
        ]);
    }

    public function blog($slug)
    {
        $blog = Blog::where('slug', $slug)->where('status', 1)->first();

        if (!$blog) {
            return $this->notFound('Blog post not found');
        }

        return response()->json([
            'data' => $this->blogSummary($blog) + [
                'description' => $blog->description,
                'meta_title' => $blog->meta_title,
                'meta_description' => $blog->meta_description,
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    public function coupons()
    {
        $today = strtotime(date('d-m-Y'));
        $coupons = Coupon::where('start_date', '<=', $today)->where('end_date', '>=', $today)->latest()->paginate(15);

        return response()->json([
            'data' => $coupons->getCollection()->map(function ($coupon) {
                $details = json_decode($coupon->details, true) ?: [];
                $shop = $coupon->user && $coupon->user->user_type == 'seller' ? $coupon->user->shop : null;

                return [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'discount' => (float) $coupon->discount,
                    'discount_type' => $coupon->discount_type,
                    'discount_string' => $coupon->discount_type == 'amount'
                        ? format_price(convert_price($coupon->discount))
                        : $coupon->discount . '%',
                    'min_buy' => isset($details['min_buy']) ? format_price(convert_price($details['min_buy'])) : null,
                    'max_discount' => isset($details['max_discount']) ? format_price(convert_price($details['max_discount'])) : null,
                    'end_date' => date('d-m-Y', $coupon->end_date),
                    'shop' => $shop ? ['id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug] : null,
                ];
            }),
            'meta' => $this->meta($coupons),
            'success' => true,
            'status' => 200,
        ]);
    }

    // Any page by slug: policies (terms, privacypolicy, ...) and admin-made custom pages.
    public function page($slug)
    {
        $page = Page::where('slug', $slug)->first();

        if (!$page) {
            return $this->notFound('Page not found');
        }

        return response()->json([
            'data' => [
                'title' => $page->getTranslation('title'),
                'slug' => $page->slug,
                'content' => $page->getTranslation('content'),
                'meta_title' => $page->meta_title,
                'meta_description' => $page->meta_description,
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    // Public lookup by order code, as on the Blade track-your-order page. It returns
    // status information only, without the customer's name, email or address.
    public function trackOrder(Request $request)
    {
        $order = $request->filled('order_code')
            ? Order::with('orderDetails.product')->where('code', $request->order_code)->first()
            : null;

        if (!$order) {
            return $this->notFound('No order found with this code');
        }

        return response()->json([
            'data' => [
                'code' => $order->code,
                'date' => date('d-m-Y h:i A', $order->date),
                'payment_type' => ucfirst(str_replace('_', ' ', $order->payment_type)),
                'payment_status' => $order->payment_status,
                'delivery_status' => $order->delivery_status,
                'delivery_status_string' => ucfirst(str_replace('_', ' ', $order->delivery_status)),
                'tracking_code' => $order->tracking_code,
                'total' => single_price($order->orderDetails->sum('price') + $order->orderDetails->sum('tax')),
                'items' => $order->orderDetails->map(fn ($detail) => [
                    'product_name' => $detail->product ? $detail->product->getTranslation('name') : translate('Product unavailable'),
                    'variation' => $detail->variation,
                    'quantity' => $detail->quantity,
                    'delivery_status' => $detail->delivery_status,
                ]),
            ],
            'success' => true,
            'status' => 200,
        ]);
    }

    private function blogSummary($blog)
    {
        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'short_description' => $blog->short_description,
            'banner' => $blog->banner ? uploaded_asset($blog->banner) : null,
            'category' => optional($blog->category)->category_name,
            'date' => optional($blog->created_at)->format('d M Y'),
        ];
    }

    private function meta($paginator)
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ];
    }
}
