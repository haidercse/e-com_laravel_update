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
        { path: 'categories/:id', name: 'category', component: CategoryProductsView },
        { path: 'products/:id', name: 'product', component: ProductDetailView },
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
        { path: 'sellers/:id', name: 'shop', component: ShopView },
        { path: 'brands', name: 'brands', component: BrandsView },
        { path: 'brands/:id', name: 'brand-products', component: CatalogListView },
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
