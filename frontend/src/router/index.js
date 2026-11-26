import { createRouter, createWebHistory } from 'vue-router';
import MainLayout from '../layouts/MainLayout.vue';
import HomeView from '../views/HomeView.vue';
import CategoriesView from '../views/CategoriesView.vue';
import CategoryProductsView from '../views/CategoryProductsView.vue';
import ProductDetailView from '../views/ProductDetailView.vue';
import AccountView from '../views/AccountView.vue';
import SearchView from '../views/SearchView.vue';
import CheckoutView from '../views/CheckoutView.vue';
import ChatView from '../views/ChatView.vue';
import DeliveryView from '../views/DeliveryView.vue';
import ShopView from '../views/ShopView.vue';
import PolicyView from '../views/PolicyView.vue';
import CatalogListView from '../views/CatalogListView.vue';
import { findCategoryById } from '../services/categories';

// Pages converted from resources/views/frontend load on demand. Their paths
// match the old Blade URLs so existing links and bookmarks keep working.
const BrandsView = () => import('../views/BrandsView.vue');
const FlashDealsView = () => import('../views/FlashDealsView.vue');
const FlashDealView = () => import('../views/FlashDealView.vue');
const CartView = () => import('../views/CartView.vue');
const CompareView = () => import('../views/CompareView.vue');
const CouponsView = () => import('../views/CouponsView.vue');
const TrackOrderView = () => import('../views/TrackOrderView.vue');
const OrderConfirmedView = () => import('../views/OrderConfirmedView.vue');
const BlogListView = () => import('../views/BlogListView.vue');
const BlogPostView = () => import('../views/BlogPostView.vue');
const SupportTicketsView = () => import('../views/SupportTicketsView.vue');
const NotificationsView = () => import('../views/NotificationsView.vue');
const WishlistView = () => import('../views/WishlistView.vue');

const policyPages = ['sellerpolicy', 'returnpolicy', 'supportpolicy', 'terms', 'privacypolicy'];

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      component: MainLayout,
      children: [
        { path: '', name: 'home', component: HomeView },
        { path: 'categories', name: 'categories', component: CategoriesView },
        // Category pages use the slug, like the Blade site: /category/smartphones.
        { path: 'category/:slug', name: 'category', component: CategoryProductsView },
        // Old id links (/categories/42) move to the slug URL.
        {
          path: 'categories/:id(\\d+)',
          // Never rendered: beforeEnter always redirects (a `redirect` record would skip the guard).
          component: { render: () => null },
          beforeEnter: async (to) => {
            const category = await findCategoryById(to.params.id);
            return category ? { name: 'category', params: { slug: category.slug }, query: to.query } : { name: 'categories' };
          },
        },
        // Product pages use the slug, like the Blade site: /product/<slug>.
        { path: 'product/:slug', name: 'product', component: ProductDetailView },
        // Old id links (/products/71) still open and are replaced by the slug URL.
        { path: 'products/:id(\\d+)', name: 'product-by-id', component: ProductDetailView },
        { path: 'search', name: 'search', component: SearchView },
        { path: 'account', name: 'account', component: AccountView },
        { path: 'checkout', name: 'checkout', component: CheckoutView },
        { path: 'order-confirmed', name: 'order-confirmed', component: OrderConfirmedView },
        { path: 'cart', name: 'cart', component: CartView },
        { path: 'compare', name: 'compare', component: CompareView },
        { path: 'messages', name: 'messages', component: ChatView },
        { path: 'delivery', name: 'delivery', component: DeliveryView },
        // /shops belongs to the seller panel (Route::resource('shops')), so the
        // public shop pages use the Blade listing URL /sellers.
        { path: 'sellers', name: 'shops', component: ShopView },
        // Shop and brand pages use the slug, like the Blade site: /shop/<slug>, /brand/<slug>.
        { path: 'shop/:slug', name: 'shop', component: ShopView },
        { path: 'brands', name: 'brands', component: BrandsView },
        { path: 'brand/:slug', name: 'brand-products', component: CatalogListView },
        // Old id links still open and are replaced by the slug URL once loaded.
        { path: 'sellers/:id(\\d+)', name: 'shop-by-id', component: ShopView },
        { path: 'brands/:id(\\d+)', name: 'brand-by-id', component: CatalogListView },
        { path: 'deals', name: 'today-deals', component: CatalogListView },
        { path: 'featured', name: 'featured-products', component: CatalogListView },
        { path: 'best-sellers', name: 'best-sellers', component: CatalogListView },
        { path: 'inhouse', name: 'inhouse', component: CatalogListView },
        { path: 'flash-deals', name: 'flash-deals', component: FlashDealsView },
        { path: 'flash-deal/:slug', name: 'flash-deal', component: FlashDealView },
        { path: 'coupons', name: 'coupons', component: CouponsView },
        { path: 'track-your-order', name: 'track-order', component: TrackOrderView },
        { path: 'blog', name: 'blog', component: BlogListView },
        { path: 'blog/:slug', name: 'blog-post', component: BlogPostView },
        { path: 'support-tickets', name: 'support-tickets', component: SupportTicketsView },
        { path: 'support-tickets/:id', name: 'support-ticket', component: SupportTicketsView },
        { path: 'notifications', name: 'notifications', component: NotificationsView },
        { path: 'wishlist', name: 'wishlist', component: WishlistView },
        { path: 'policies/:type', name: 'policy', component: PolicyView },
        ...policyPages.map((slug) => ({ path: slug, name: `page-${slug}`, component: PolicyView, meta: { slug } })),
        // Admin-made custom pages live at /{slug}, as in the Blade site.
        { path: ':slug', name: 'custom-page', component: PolicyView },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
  scrollBehavior: () => ({ top: 0 }),
});

export default router;
