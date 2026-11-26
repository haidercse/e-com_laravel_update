<script setup>
import { computed, onMounted, ref } from 'vue';
import { useHead } from '@unhead/vue';
import { useRoute, useRouter } from 'vue-router';
import api, { extractList, resolveAssetUrl } from '../services/api';
import { useAuth } from '../services/auth';
import { useCart } from '../services/cart';
import { authApi, catalogApi, customerApi, gatewayApi, commerceApi } from '../services/endpoints';
import { productRoute } from '../services/products';

const auth = useAuth();
const route = useRoute();
const router = useRouter();
const cart = useCart();
const mode = ref('login');
const form = ref({ name: '', email: '', password: '', accountType: 'customer' });
const notice = ref('');
const busy = ref(false);
const orders = ref([]);
const orderStatusFilter = ref('');
const ordersLoading = ref(false);
const cancelingOrderId = ref(null);
const addresses = ref([]);
const counters = ref({});
const section = ref('orders');
const profileName = ref('');
const profilePhone = ref('');
const profilePassword = ref('');
const profilePasswordConfirm = ref('');
const signupUserId = ref(null);
const verificationCode = ref('');
const resetCode = ref('');
const resetPassword = ref('');
const wishlist = ref([]);
const wallet = ref({ balance: '—', last_recharged: '' });
const walletHistory = ref([]);
const walletPaymentTypes = ref([]);
const rechargeOpen = ref(false);
const rechargeAmount = ref('');
const rechargeType = ref('');
const rechargeMessage = ref('');
const clubPoints = ref([]);
const refundRequests = ref([]);
const addressFormOpen = ref(false);
const addressForm = ref({ address: '', country_name: '', country_id: '', state_id: '', city_id: '', postal_code: '', phone: '', latitude: '', longitude: '' });
const countries = ref([]);
const countrySuggestionsOpen = ref(false);
const states = ref([]);
const statesLoading = ref(false);
const cities = ref([]);
const citiesLoading = ref(false);
const returnOrderId = ref('');
const orderItems = ref([]);
const refundItemId = ref('');
const refundReason = ref('');
const expandedOrderId = ref('');
const orderDetails = ref(null);
const detailItems = ref([]);
const user = computed(() => auth.user.value);

useHead({ title: computed(() => `${user.value ? 'My account' : 'Sign in'} — FlixShop`) });

onMounted(async () => {
  if (typeof route.query.section === 'string') section.value = route.query.section;
  if (!localStorage.getItem('ecom_access_token')) return;
  // Show the loading state (not "No orders found") until the first response arrives.
  ordersLoading.value = true;
  try {
    if (!user.value) {
      await auth.loadUser().catch(() => {});
    }
    await loadAccountData();
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  }
});

// The invoice needs the API token, so it is fetched as a file instead of a plain link.
const downloadingInvoiceId = ref(null);
async function downloadInvoice(order) {
  downloadingInvoiceId.value = order.id;
  try {
    const response = await api.get(`/invoice/download/${encodeURIComponent(order.id)}`, { responseType: 'blob' });
    const url = URL.createObjectURL(response.data);
    const link = document.createElement('a');
    link.href = url;
    link.download = `order-${order.code || order.id}.pdf`;
    // Firefox only follows download links that are in the document.
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  } catch {
    notice.value = 'The invoice could not be downloaded. Please try again.';
  } finally {
    downloadingInvoiceId.value = null;
  }
}

async function loadOrders(status = null) {
  const id = user.value?.id || localStorage.getItem('ecom_user_id');
  if (!id) return;
  if (status !== null) {
    orderStatusFilter.value = status;
  }
  ordersLoading.value = true;
  try {
    const params = {};
    if (orderStatusFilter.value) {
      params.delivery_status = orderStatusFilter.value;
    }
    const response = await commerceApi.purchaseHistory(id, params);
    orders.value = safeList(response.data);
  } catch (error) {
    console.error('Failed to load orders:', error);
  } finally {
    ordersLoading.value = false;
  }
}

async function loadAccountData() {
  const id = user.value?.id || localStorage.getItem('ecom_user_id');
  if (!id) return;
  profileName.value = user.value?.name || '';
  profilePhone.value = user.value?.phone || '';
  // Countries are only needed by the address form, so they load alongside the rest.
  customerApi.countries()
    .then(({ data }) => { countries.value = safeList(data); })
    .catch(() => { countries.value = []; });
  const results = await Promise.allSettled([
    loadOrders(),
    api.get(`/user/shipping/address/${encodeURIComponent(id)}`),
    api.get(`/profile/counters/${encodeURIComponent(id)}`),
    customerApi.wishlist(id),
    customerApi.walletBalance(id),
    customerApi.walletHistory(id),
    customerApi.clubPoints(id),
    customerApi.refunds(id),
    catalogApi.paymentTypes({ mode: 'wallet' }),
  ]);
  if (results[1].status === 'fulfilled') addresses.value = safeList(results[1].value.data);
  if (results[2].status === 'fulfilled') counters.value = results[2].value.data || {};
  if (results[3].status === 'fulfilled') wishlist.value = safeList(results[3].value.data);
  if (results[4].status === 'fulfilled') wallet.value = results[4].value.data || wallet.value;
  if (results[5].status === 'fulfilled') walletHistory.value = safeList(results[5].value.data);
  if (results[6].status === 'fulfilled') clubPoints.value = safeList(results[6].value.data);
  if (results[7].status === 'fulfilled') refundRequests.value = safeList(results[7].value.data);
  if (results[8].status === 'fulfilled') {
    walletPaymentTypes.value = safeList(results[8].value.data);
    rechargeType.value ||= walletPaymentTypes.value[0]?.payment_type_key || '';
  }
}

async function startWalletRecharge() {
  const amount = Number(rechargeAmount.value);
  if (!Number.isFinite(amount) || amount <= 0 || !rechargeType.value) { rechargeMessage.value = 'Enter an amount and choose a payment method.'; return; }
  busy.value = true;
  rechargeMessage.value = '';
  const key = rechargeType.value.toLowerCase();
  const payload = { payment_type: 'wallet_payment', user_id: user.value.id, amount };
  try {
    const apiBase = import.meta.env.VITE_API_BASE_URL || '/api/v2';
    const browserGateways = { stripe: '/stripe', razor: '/razorpay/pay-with-razorpay', paystack: '/paystack/init', iyzico: '/iyzico/init', ssl: '/sslcommerz/begin', paytm: '/paytm/payment/pay' };
    const browserGateway = Object.entries(browserGateways).find(([needle]) => key.includes(needle));
    if (browserGateway) {
      const target = new URL(`${apiBase}${browserGateway[1]}`, window.location.origin);
      Object.entries(payload).forEach(([name, value]) => target.searchParams.set(name, String(value)));
      window.location.assign(target.toString());
      return;
    }
    let response;
    if (key.includes('paypal')) response = await gatewayApi.paypalUrl(payload);
    else if (key.includes('flutterwave')) response = await gatewayApi.flutterwaveUrl(payload);
    else if (key.includes('bkash')) response = await gatewayApi.bkashBegin(payload);
    else if (key.includes('nagad')) response = await gatewayApi.nagadBegin(payload);
    else throw new Error('This wallet payment method is not supported in the browser.');
    if (response.data?.url) { window.location.assign(response.data.url); return; }
    throw new Error(response.data?.message || 'The payment provider did not return a checkout link.');
  } catch (error) { rechargeMessage.value = error.response?.data?.message || error.message; }
  finally { busy.value = false; }
}

async function loadStates() {
  states.value = [];
  cities.value = [];
  addressForm.value.state_id = '';
  addressForm.value.city_id = '';
  if (!addressForm.value.country_id) return;
  statesLoading.value = true;
  try { const { data } = await customerApi.statesByCountry(addressForm.value.country_id); states.value = safeList(data); }
  catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { statesLoading.value = false; }
}

function onCountryInput() {
  // Typing shows the suggestions again (e.g. after a country was already chosen).
  countrySuggestionsOpen.value = true;
  const countryName = addressForm.value.country_name.trim().toLowerCase();
  const country = countries.value.find((item) => String(item.name || '').trim().toLowerCase() === countryName);
  addressForm.value.country_id = country ? String(country.id) : '';
  addressForm.value.state_id = '';
  addressForm.value.city_id = '';
  states.value = [];
  cities.value = [];
  if (country) loadStates();
}

const countrySuggestions = computed(() => {
  const search = addressForm.value.country_name.trim().toLowerCase();
  return countries.value
    .filter((country) => !search || String(country.name || '').toLowerCase().includes(search))
    .slice(0, 8);
});

function selectCountry(country) {
  addressForm.value.country_name = country.name;
  addressForm.value.country_id = String(country.id);
  countrySuggestionsOpen.value = false;
  loadStates();
}

async function loadCities() {
  cities.value = [];
  addressForm.value.city_id = '';
  if (!addressForm.value.state_id) return;
  citiesLoading.value = true;
  try { const { data } = await customerApi.citiesByState(addressForm.value.state_id); cities.value = safeList(data); }
  catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { citiesLoading.value = false; }
}

async function saveAddress() {
  busy.value = true;
  notice.value = '';
  try {
    if (!addressForm.value.country_id) {
      throw new Error('Choose a country from the country suggestions.');
    }
    const { data } = await customerApi.createAddress({ ...addressForm.value, user_id: user.value.id });
    if (!data?.result) throw new Error(data?.message || 'Could not save address.');
    addressFormOpen.value = false;
    addressForm.value = { address: '', country_name: '', country_id: '', state_id: '', city_id: '', postal_code: '', phone: '', latitude: '', longitude: '' };
    addresses.value = safeList((await customerApi.addresses(user.value.id)).data);
    notice.value = data.message || 'Address saved.';
  } catch (error) {
    const validationErrors = error.response?.data?.errors;
    notice.value = (validationErrors && Object.values(validationErrors).flat()[0])
      || error.response?.data?.message
      || error.message;
  }
  finally { busy.value = false; }
}

async function setDefaultAddress(address) {
  try {
    await customerApi.makeDefaultAddress({ id: address.id, user_id: user.value.id });
    addresses.value = safeList((await customerApi.addresses(user.value.id)).data);
    notice.value = 'Default address updated.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function deleteAddress(address) {
  try {
    await customerApi.deleteAddress(address.id);
    addresses.value = safeList((await customerApi.addresses(user.value.id)).data);
    notice.value = 'Address removed.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function removeSaved(item) {
  try {
    await customerApi.removeWishlist(item.id);
    wishlist.value = wishlist.value.filter((entry) => entry.id !== item.id);
    notice.value = 'Item removed from your saved list.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function convertPoints(point) {
  try {
    const { data } = await customerApi.convertClubPoints({ id: point.id, user_id: user.value.id });
    notice.value = data.message || 'Points converted to wallet balance.';
    await loadAccountData();
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function openReturnForm(order) {
  returnOrderId.value = String(order.id);
  orderItems.value = [];
  refundItemId.value = '';
  try {
    const { data } = await commerceApi.purchaseItems(order.id);
    orderItems.value = safeList(data).filter((item) => item.refund_button);
    refundItemId.value = orderItems.value[0]?.id ? String(orderItems.value[0].id) : '';
    if (!orderItems.value.length) notice.value = 'This order has no items currently eligible for a refund.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function toggleOrderDetails(order) {
  if (expandedOrderId.value === String(order.id)) { expandedOrderId.value = ''; return; }
  expandedOrderId.value = String(order.id);
  orderDetails.value = null;
  detailItems.value = [];
  try {
    const [detailResponse, itemResponse] = await Promise.all([
      commerceApi.purchaseDetails(order.id),
      commerceApi.purchaseItems(order.id),
    ]);
    orderDetails.value = safeList(detailResponse.data)[0] || null;
    detailItems.value = safeList(itemResponse.data);
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

async function cancelOrder(order) {
  if (!confirm(`Are you sure you want to cancel order ${orderReference(order)}?`)) {
    return;
  }
  cancelingOrderId.value = order.id;
  notice.value = '';
  try {
    const { data } = await commerceApi.cancelOrder(order.id);
    if (!data?.result) throw new Error(data?.message || 'Could not cancel order.');
    notice.value = data.message || 'Order has been cancelled.';
    await loadOrders();
    if (expandedOrderId.value === String(order.id)) {
      expandedOrderId.value = '';
    }
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  } finally {
    cancelingOrderId.value = null;
  }
}

function getStepIndex(deliveryStatus) {
  const status = String(deliveryStatus || '').toLowerCase();
  if (status === 'delivered') return 4;
  if (status === 'on_delivery' || status === 'on_the_way' || status === 'picked_up') return 3;
  if (status === 'confirmed') return 2;
  if (status === 'cancelled') return -1;
  return 1;
}

function deliveryBadgeClass(deliveryStatus) {
  const status = String(deliveryStatus || '').toLowerCase();
  if (status === 'delivered') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
  if (status === 'on_delivery' || status === 'on_the_way' || status === 'picked_up') return 'bg-purple-50 text-purple-700 border-purple-200';
  if (status === 'confirmed') return 'bg-blue-50 text-blue-700 border-blue-200';
  if (status === 'cancelled') return 'bg-rose-50 text-rose-700 border-rose-200';
  return 'bg-amber-50 text-amber-700 border-amber-200';
}

function paymentBadgeClass(paymentStatus) {
  const status = String(paymentStatus || '').toLowerCase();
  if (status === 'paid') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
  return 'bg-rose-50 text-rose-700 border-rose-200';
}

async function submitRefund() {
  try {
    const { data } = await customerApi.requestRefund({ id: refundItemId.value, user_id: user.value.id, reason: refundReason.value });
    if (!data?.success) throw new Error(data?.message || 'Could not send refund request.');
    notice.value = data.message || 'Refund request sent.';
    returnOrderId.value = '';
    refundReason.value = '';
    refundRequests.value = safeList((await customerApi.refunds(user.value.id)).data);
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
}

function safeList(payload) {
  try { return extractList(payload); } catch { return []; }
}

async function submitAuth() {
  busy.value = true;
  notice.value = '';
  try {
    if (mode.value === 'login') {
      await auth.login(form.value);
      if (auth.user.value?.type === 'delivery_boy' || auth.user.value?.user_type === 'delivery_boy') {
        await router.replace({ name: 'delivery' });
        return;
      }
      await cart.refresh();
      if (typeof route.query.next === 'string' && route.query.next.startsWith('/') && !route.query.next.startsWith('//')) {
        await router.replace(route.query.next);
        return;
      }
      await loadAccountData();
      notice.value = 'You are signed in.';
    } else {
      const result = await auth.signup(form.value);
      form.value.password = '';
      await cart.refresh();
      if (typeof route.query.next === 'string' && route.query.next.startsWith('/') && !route.query.next.startsWith('//')) {
        await router.replace(route.query.next);
        return;
      }
      await loadAccountData();
      notice.value = result.message || 'Your account has been created and you are signed in.';
    }
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  } finally {
    busy.value = false;
  }
}

async function confirmSignup() {
  busy.value = true;
  notice.value = '';
  try {
    const { data } = await api.post('/auth/confirm_code', {
      user_id: signupUserId.value,
      verification_code: verificationCode.value,
    });
    if (!data?.result) throw new Error(data?.message || 'The verification code was not accepted.');
    mode.value = 'login';
    verificationCode.value = '';
    notice.value = data.message || 'Your email is verified. You can sign in now.';
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  } finally {
    busy.value = false;
  }
}

async function resendCode() {
  busy.value = true;
  try {
    const { data } = await api.post('/auth/resend_code', { user_id: signupUserId.value, verify_by: 'email' });
    notice.value = data?.message || 'A new verification code has been sent.';
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  } finally {
    busy.value = false;
  }
}

async function requestPasswordReset() {
  busy.value = true;
  notice.value = '';
  try {
    const { data } = await authApi.forgetPassword({ email_or_phone: form.value.email, send_code_by: 'email' });
    if (!data?.result) throw new Error(data?.message || 'Could not send reset code.');
    mode.value = 'reset';
    notice.value = data.message || 'A reset code was sent to your email.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { busy.value = false; }
}

async function confirmPasswordReset() {
  busy.value = true;
  notice.value = '';
  try {
    const { data } = await authApi.confirmPasswordReset({
      email_or_phone: form.value.email,
      send_code_by: 'email',
      verification_code: resetCode.value,
      password: resetPassword.value,
    });
    if (!data?.result) throw new Error(data?.message || 'Could not reset your password.');
    mode.value = 'login';
    resetCode.value = '';
    resetPassword.value = '';
    notice.value = data.message || 'Password reset. Sign in with your new password.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { busy.value = false; }
}

async function resendResetCode() {
  busy.value = true;
  try {
    const { data } = await authApi.resendPasswordCode({ email_or_phone: form.value.email, verify_by: 'email' });
    notice.value = data?.message || 'A new reset code was sent.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { busy.value = false; }
}

async function saveProfile() {
  busy.value = true;
  notice.value = '';
  try {
    if (profilePassword.value) {
      if (profilePassword.value.length < 6) {
        throw new Error('Password must be at least 6 characters.');
      }
      if (profilePassword.value !== profilePasswordConfirm.value) {
        throw new Error('New password and confirm password do not match.');
      }
    }
    const payload = {
      id: user.value.id,
      name: profileName.value,
      phone: profilePhone.value,
    };
    if (profilePassword.value) {
      payload.password = profilePassword.value;
    }
    const { data } = await api.post('/profile/update', payload);
    if (!data?.result) throw new Error(data?.message || 'Profile could not be updated.');
    
    await auth.loadUser().catch(() => {});
    profilePassword.value = '';
    profilePasswordConfirm.value = '';
    notice.value = data.message || 'Profile updated successfully.';
  } catch (error) {
    notice.value = error.response?.data?.message || error.message;
  } finally {
    busy.value = false;
  }
}

async function uploadAvatar(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type) || file.size > 2 * 1024 * 1024) {
    notice.value = 'Choose a JPG, PNG, WebP, or GIF image under 2 MB.';
    event.target.value = '';
    return;
  }
  busy.value = true;
  try {
    const encoded = await new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result).split(',')[1] || '');
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
    const extension = file.name.split('.').pop().toLowerCase().replace(/[^a-z0-9]/g, '') || 'jpg';
    const { data } = await customerApi.updateProfileImage({ id: user.value.id, filename: `profile-${Date.now()}.${extension}`, image: encoded });
    if (!data?.result) throw new Error(data?.message || 'Could not update your photo.');
    await auth.loadUser();
    notice.value = data.message || 'Profile photo updated.';
  } catch (error) { notice.value = error.response?.data?.message || error.message; }
  finally { busy.value = false; event.target.value = ''; }
}

async function signOut() {
  try { await auth.logout(); } catch { auth.clear(); }
  orders.value = [];
  addresses.value = [];
  counters.value = {};
  wishlist.value = [];
  notice.value = 'You have signed out.';
}

function orderReference(order) {
  return order.code || order.order_code || `Order #${order.id}`;
}

function money(value) {
  if (typeof value === 'string' && /[^\d.,\s-]/.test(value)) return value;
  return `৳${Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })}`;
}
</script>

<template>
  <section v-if="!user" class="mx-auto max-w-md rounded-2xl border border-gray-100 bg-white p-6 shadow-card sm:p-8">
    <div class="mb-6">
      <p class="text-xs font-bold uppercase tracking-wider text-brand">FlixShop account</p>
      <h1 class="mt-2 text-2xl font-extrabold text-ink">{{ mode === 'login' ? 'Welcome back' : mode === 'verify' ? 'Verify your email' : mode === 'forgot' ? 'Reset your password' : mode === 'reset' ? 'Choose a new password' : 'Create your account' }}</h1>
      <p class="mt-2 text-sm leading-6 text-muted">Sign in to manage your orders, addresses, and shopping profile.</p>
    </div>
    <form v-if="mode === 'forgot'" class="space-y-4" @submit.prevent="requestPasswordReset">
      <label class="block text-sm font-semibold text-ink">Email address<input v-model.trim="form.email" required type="email" autocomplete="email" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" /></label>
      <p v-if="notice" class="rounded-lg bg-brand-tint px-3 py-2 text-sm text-ink" role="status">{{ notice }}</p>
      <button class="w-full rounded-lg bg-brand px-4 py-3 font-bold text-white disabled:opacity-60" :disabled="busy">{{ busy ? 'Sending…' : 'Send reset code' }}</button>
    </form>
    <form v-else-if="mode === 'reset'" class="space-y-4" @submit.prevent="confirmPasswordReset">
      <label class="block text-sm font-semibold text-ink">Reset code<input v-model.trim="resetCode" required inputmode="numeric" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" /></label>
      <label class="block text-sm font-semibold text-ink">New password<input v-model="resetPassword" required minlength="6" type="password" autocomplete="new-password" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" /></label>
      <p v-if="notice" class="rounded-lg bg-brand-tint px-3 py-2 text-sm text-ink" role="status">{{ notice }}</p>
      <button class="w-full rounded-lg bg-brand px-4 py-3 font-bold text-white disabled:opacity-60" :disabled="busy">{{ busy ? 'Saving…' : 'Reset password' }}</button>
      <button class="w-full py-2 text-sm font-semibold text-brand" type="button" :disabled="busy" @click="resendResetCode">Resend code</button>
    </form>
    <form v-else-if="mode !== 'verify'" class="space-y-4" @submit.prevent="submitAuth">
      <label v-if="mode === 'login'" class="block text-sm font-semibold text-ink">Sign in as<select v-model="form.accountType" class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-brand"><option value="customer">Customer or seller</option><option value="delivery_boy">Delivery staff</option></select></label>
      <label v-if="mode === 'signup'" class="block text-sm font-semibold text-ink">Full name
        <input v-model.trim="form.name" required autocomplete="name" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
      </label>
      <label class="block text-sm font-semibold text-ink">Email address
        <input v-model.trim="form.email" required type="email" autocomplete="email" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
      </label>
      <label class="block text-sm font-semibold text-ink">Password
        <input v-model="form.password" required minlength="6" type="password" :autocomplete="mode === 'login' ? 'current-password' : 'new-password'" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
      </label>
      <p v-if="notice || auth.error.value" class="rounded-lg bg-brand-tint px-3 py-2 text-sm text-ink" role="status">{{ auth.error.value || notice }}</p>
      <button class="w-full rounded-lg bg-brand px-4 py-3 font-bold text-white transition hover:bg-brand-hover disabled:opacity-60" :disabled="busy || auth.loading.value">
        {{ busy || auth.loading.value ? 'Please wait…' : mode === 'login' ? 'Sign in' : 'Create account' }}
      </button>
    </form>
    <form v-else class="space-y-4" @submit.prevent="confirmSignup">
      <label class="block text-sm font-semibold text-ink">Verification code
        <input v-model.trim="verificationCode" required inputmode="numeric" autocomplete="one-time-code" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
      </label>
      <p v-if="notice" class="rounded-lg bg-brand-tint px-3 py-2 text-sm text-ink" role="status">{{ notice }}</p>
      <button class="w-full rounded-lg bg-brand px-4 py-3 font-bold text-white hover:bg-brand-hover disabled:opacity-60" :disabled="busy">{{ busy ? 'Please wait…' : 'Verify email' }}</button>
      <button class="w-full py-2 text-sm font-semibold text-brand" type="button" :disabled="busy" @click="resendCode">Resend code</button>
    </form>
    <button v-if="mode === 'login'" class="mt-4 w-full text-sm font-semibold text-muted hover:text-brand" type="button" @click="mode = 'forgot'; notice = ''">Forgot password?</button>
    <button v-if="mode === 'forgot' || mode === 'reset'" class="mt-4 w-full text-sm font-semibold text-brand" type="button" @click="mode = 'login'; notice = ''">Back to sign in</button>
    <button v-if="mode === 'login' || mode === 'signup'" class="mt-5 w-full text-sm font-semibold text-brand hover:text-brand-hover" type="button" @click="mode = mode === 'login' ? 'signup' : 'login'; notice = ''">
      {{ mode === 'login' ? 'New here? Create an account' : 'Already have an account? Sign in' }}
    </button>
  </section>

  <section v-else class="mx-auto max-w-5xl">
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-2xl bg-gradient-to-r from-brand to-brand-hover p-6 text-white shadow-card sm:p-8">
      <div>
        <p class="text-xs font-bold uppercase tracking-wider text-white/75">Your account</p>
        <h1 class="mt-2 text-2xl font-extrabold sm:text-3xl">Hello, {{ user.name || user.email }}</h1>
        <p class="mt-1 text-sm text-white/80">{{ user.email || user.phone }}</p>
      </div>
      <button class="rounded-full border border-white/40 px-4 py-2 text-sm font-semibold transition hover:bg-white/10" type="button" @click="signOut">Sign out</button>
    </div>
    <p v-if="notice" class="mt-4 rounded-lg bg-brand-tint px-4 py-3 text-sm text-ink" role="status">{{ notice }}</p>

    <div class="mt-5 grid grid-cols-3 gap-3">
      <div class="rounded-xl bg-white p-4 text-center shadow-card"><p class="text-2xl font-extrabold text-brand">{{ counters.order_count ?? orders.length }}</p><p class="mt-1 text-xs text-muted">Orders</p></div>
      <div class="rounded-xl bg-white p-4 text-center shadow-card"><p class="text-2xl font-extrabold text-brand">{{ counters.cart_item_count ?? cart.count.value }}</p><p class="mt-1 text-xs text-muted">Cart items</p></div>
      <div class="rounded-xl bg-white p-4 text-center shadow-card"><p class="text-2xl font-extrabold text-brand">{{ counters.wishlist_item_count ?? 0 }}</p><p class="mt-1 text-xs text-muted">Saved items</p></div>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-[220px_minmax(0,1fr)]">
      <nav class="flex gap-2 overflow-x-auto rounded-xl bg-white p-2 shadow-card lg:block lg:space-y-1" aria-label="Account sections">
        <button v-for="item in [{ id: 'orders', label: 'Order history' }, { id: 'addresses', label: 'Addresses' }, { id: 'wishlist', label: 'Saved items' }, { id: 'wallet', label: 'Wallet' }, { id: 'points', label: 'Club points' }, { id: 'refunds', label: 'Refund requests' }, { id: 'profile', label: 'Profile settings' }]" :key="item.id" class="shrink-0 rounded-lg px-4 py-3 text-left text-sm font-semibold lg:block lg:w-full" :class="section === item.id ? 'bg-brand-tint text-brand' : 'text-muted hover:bg-gray-50'" type="button" @click="item.id === 'wishlist' ? router.push({ name: 'wishlist' }) : (section = item.id)">{{ item.label }}</button>
        <RouterLink to="/notifications" class="block shrink-0 rounded-lg px-4 py-3 text-left text-sm font-semibold text-muted hover:bg-gray-50 lg:w-full">Notifications</RouterLink>
        <RouterLink to="/support-tickets" class="block shrink-0 rounded-lg px-4 py-3 text-left text-sm font-semibold text-muted hover:bg-gray-50 lg:w-full">Support tickets</RouterLink>
      </nav>

      <div class="min-h-64 rounded-xl bg-white p-5 shadow-card sm:p-6">
        <template v-if="section === 'orders'">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-lg font-bold text-ink">Order history</h2>
              <p class="text-xs text-muted">Track your order status, delivery progress, and invoices.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
              <button
                v-for="filter in [
                  { label: 'All', value: '' },
                  { label: 'Pending', value: 'pending' },
                  { label: 'Confirmed', value: 'confirmed' },
                  { label: 'On delivery', value: 'on_delivery' },
                  { label: 'Delivered', value: 'delivered' },
                  { label: 'Cancelled', value: 'cancelled' },
                ]"
                :key="filter.value"
                type="button"
                class="rounded-lg px-2.5 py-1 text-xs font-semibold transition"
                :class="orderStatusFilter === filter.value ? 'bg-brand text-white shadow-sm' : 'bg-gray-100 text-muted hover:bg-gray-200'"
                @click="loadOrders(filter.value)"
              >
                {{ filter.label }}
              </button>
            </div>
          </div>

          <div v-if="ordersLoading" class="mt-8 flex flex-col items-center justify-center py-12 text-muted">
            <div class="h-8 w-8 animate-spin rounded-full border-2 border-brand border-t-transparent"></div>
            <p class="mt-3 text-sm">Loading your orders…</p>
          </div>

          <div v-else-if="orders.length" class="mt-5 space-y-4">
            <article
              v-for="(order, index) in orders"
              :key="order.id || index"
              class="overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-gray-300 hover:shadow-sm"
            >
              <!-- Order Card Top Bar -->
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gray-50/75 p-4 sm:px-5">
                <div class="flex flex-wrap items-center gap-3">
                  <span class="font-extrabold text-ink tracking-tight">{{ orderReference(order) }}</span>
                  <span class="text-xs text-muted">Placed on {{ order.date || 'Recently' }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                  <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                    :class="deliveryBadgeClass(order.delivery_status)"
                  >
                    {{ order.delivery_status_string || order.delivery_status || 'Order Placed' }}
                  </span>

                  <span
                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                    :class="paymentBadgeClass(order.payment_status)"
                  >
                    {{ order.payment_status_string || (order.payment_status === 'paid' ? 'Paid' : 'Unpaid') }}
                  </span>

                  <span class="text-xs font-bold text-ink sm:ml-2">
                    {{ money(order.grand_total || order.total) }}
                  </span>
                </div>
              </div>

              <!-- Order Progress Stepper -->
              <div class="p-4 sm:p-5">
                <div v-if="String(order.delivery_status).toLowerCase() === 'cancelled'" class="rounded-lg bg-rose-50 p-3 text-xs font-medium text-rose-700 flex items-center gap-2">
                  <svg class="h-4 w-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                  </svg>
                  This order was cancelled.
                </div>

                <div v-else class="py-2">
                  <div class="relative flex items-center justify-between">
                    <div class="absolute left-0 top-1/2 -z-0 h-1 w-full -translate-y-1/2 bg-gray-200">
                      <div
                        class="h-full bg-brand transition-all duration-300"
                        :style="{ width: `${((Math.max(1, getStepIndex(order.delivery_status)) - 1) / 3) * 100}%` }"
                      ></div>
                    </div>

                    <div
                      v-for="step in [
                        { num: 1, title: 'Order Placed' },
                        { num: 2, title: 'Confirmed' },
                        { num: 3, title: 'On Delivery' },
                        { num: 4, title: 'Delivered' }
                      ]"
                      :key="step.num"
                      class="relative z-10 flex flex-col items-center"
                    >
                      <div
                        class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold transition"
                        :class="getStepIndex(order.delivery_status) >= step.num ? 'bg-brand text-white shadow' : 'bg-gray-200 text-muted'"
                      >
                        <span v-if="getStepIndex(order.delivery_status) > step.num">✓</span>
                        <span v-else>{{ step.num }}</span>
                      </div>
                      <span
                        class="mt-1.5 text-[11px] font-semibold text-center whitespace-nowrap"
                        :class="getStepIndex(order.delivery_status) >= step.num ? 'text-ink' : 'text-muted'"
                      >
                        {{ step.title }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Action Row -->
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3">
                  <div class="flex items-center gap-2 text-xs text-muted">
                    <span v-if="order.payment_type">Payment: <strong>{{ order.payment_type }}</strong></span>
                    <span v-if="order.item_count">· {{ order.item_count }} item(s)</span>
                  </div>

                  <div class="flex flex-wrap items-center gap-2">
                    <button
                      type="button"
                      class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-ink hover:bg-gray-50"
                      @click="toggleOrderDetails(order)"
                    >
                      {{ expandedOrderId === String(order.id) ? 'Hide details' : 'View details' }}
                    </button>

                    <button
                      type="button"
                      class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-ink hover:bg-gray-50 flex items-center gap-1 disabled:opacity-60"
                      :disabled="downloadingInvoiceId === order.id"
                      @click="downloadInvoice(order)"
                    >
                      <span>{{ downloadingInvoiceId === order.id ? 'Preparing…' : 'Invoice' }}</span>
                      <svg class="h-3.5 w-3.5 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                      </svg>
                    </button>

                    <button
                      v-if="order.can_cancel || (String(order.delivery_status).toLowerCase() === 'pending' && String(order.payment_status).toLowerCase() !== 'paid')"
                      type="button"
                      class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-50"
                      :disabled="cancelingOrderId === order.id"
                      @click="cancelOrder(order)"
                    >
                      {{ cancelingOrderId === order.id ? 'Cancelling…' : 'Cancel order' }}
                    </button>

                    <button
                      v-if="String(order.delivery_status).toLowerCase() === 'delivered'"
                      type="button"
                      class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand hover:bg-brand-tint"
                      @click="openReturnForm(order)"
                    >
                      Return item
                    </button>
                  </div>
                </div>

                <!-- Expanded Order Details Section -->
                <div v-if="expandedOrderId === String(order.id)" class="mt-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4 sm:p-5">
                  <div v-if="!orderDetails && !detailItems.length" class="flex items-center justify-center py-6 text-xs text-muted">
                    <div class="h-5 w-5 animate-spin rounded-full border-2 border-brand border-t-transparent mr-2"></div>
                    Loading order details…
                  </div>

                  <div v-else class="space-y-4">
                    <!-- Order Info & Shipping Address Grid -->
                    <div class="grid gap-4 sm:grid-cols-2 text-xs">
                      <div class="rounded-lg bg-white p-3.5 border border-gray-100 shadow-sm">
                        <h4 class="font-bold text-ink mb-2 uppercase tracking-wider text-[11px] text-muted">Delivery Address</h4>
                        <p v-if="orderDetails?.shipping_address?.name" class="font-semibold text-ink">{{ orderDetails.shipping_address.name }}</p>
                        <p v-if="orderDetails?.shipping_address?.address" class="text-muted mt-0.5">{{ orderDetails.shipping_address.address }}</p>
                        <p class="text-muted mt-0.5">
                          {{ [orderDetails?.shipping_address?.city, orderDetails?.shipping_address?.state, orderDetails?.shipping_address?.country, orderDetails?.shipping_address?.postal_code].filter(Boolean).join(', ') }}
                        </p>
                        <p v-if="orderDetails?.shipping_address?.phone" class="text-muted mt-1">Phone: {{ orderDetails.shipping_address.phone }}</p>
                      </div>

                      <div class="rounded-lg bg-white p-3.5 border border-gray-100 shadow-sm space-y-1.5">
                        <h4 class="font-bold text-ink mb-2 uppercase tracking-wider text-[11px] text-muted">Order Details</h4>
                        <div class="flex justify-between"><span class="text-muted">Payment method:</span><span class="font-medium text-ink">{{ orderDetails?.payment_type }}</span></div>
                        <div class="flex justify-between"><span class="text-muted">Payment status:</span><span class="font-semibold" :class="orderDetails?.payment_status === 'paid' ? 'text-emerald-700' : 'text-rose-700'">{{ orderDetails?.payment_status_string }}</span></div>
                        <div class="flex justify-between"><span class="text-muted">Delivery status:</span><span class="font-medium text-ink">{{ orderDetails?.delivery_status_string }}</span></div>
                        <div v-if="orderDetails?.tracking_code" class="flex justify-between"><span class="text-muted">Tracking code:</span><span class="font-mono font-bold text-brand">{{ orderDetails.tracking_code }}</span></div>
                      </div>
                    </div>

                    <!-- Items Purchased Table -->
                    <div class="rounded-lg bg-white border border-gray-100 shadow-sm overflow-hidden">
                      <div class="border-b border-gray-100 px-4 py-2.5 font-bold text-xs uppercase tracking-wider text-muted">Items Ordered</div>
                      <div class="divide-y divide-gray-100">
                        <div v-for="item in detailItems" :key="item.id" class="flex items-center justify-between gap-3 p-3.5 text-xs">
                          <div class="flex items-center gap-3 min-w-0">
                            <img v-if="item.product_thumbnail_image" :src="resolveAssetUrl(item.product_thumbnail_image)" class="h-10 w-10 rounded-md bg-gray-50 object-cover border border-gray-100 shrink-0" alt="Product" />
                            <div class="min-w-0">
                              <p class="font-semibold text-ink truncate">{{ item.product_name }}</p>
                              <p v-if="item.variation" class="text-muted text-[11px]">Variant: {{ item.variation }}</p>
                              <p class="text-muted text-[11px]">Qty: {{ item.quantity }} × {{ item.price }}</p>
                            </div>
                          </div>
                          <div class="text-right shrink-0">
                            <p class="font-bold text-ink">{{ item.price }}</p>
                            <span v-if="item.delivery_status_string" class="text-[10px] text-muted">{{ item.delivery_status_string }}</span>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- Price Breakdown -->
                    <div class="rounded-lg bg-white p-3.5 border border-gray-100 shadow-sm space-y-1.5 text-xs">
                      <div class="flex justify-between"><span class="text-muted">Subtotal</span><span>{{ orderDetails?.subtotal }}</span></div>
                      <div class="flex justify-between"><span class="text-muted">Shipping cost</span><span>{{ orderDetails?.shipping_cost }}</span></div>
                      <div v-if="orderDetails?.tax" class="flex justify-between"><span class="text-muted">Tax</span><span>{{ orderDetails.tax }}</span></div>
                      <div v-if="orderDetails?.coupon_discount && orderDetails.coupon_discount !== '৳0.00' && orderDetails.coupon_discount !== '$0.00'" class="flex justify-between text-emerald-700">
                        <span>Coupon discount</span><span>-{{ orderDetails.coupon_discount }}</span>
                      </div>
                      <div class="flex justify-between border-t border-gray-100 pt-1.5 font-extrabold text-sm text-ink">
                        <span>Grand total</span><span class="text-brand">{{ orderDetails?.grand_total }}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </article>
          </div>

          <div v-else class="mt-6 rounded-xl border border-dashed border-gray-200 bg-gray-50/70 p-8 text-center">
            <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-brand-tint text-brand">
              <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
              </svg>
            </div>
            <h3 class="mt-3 text-base font-bold text-ink">No orders found</h3>
            <p class="mt-1 text-xs text-muted max-w-sm mx-auto">
              {{ orderStatusFilter ? `You have no ${orderStatusFilter} orders.` : "You haven't placed any orders yet. Discover our latest collections and start shopping!" }}
            </p>
            <RouterLink to="/" class="mt-4 inline-flex items-center rounded-lg bg-brand px-4 py-2 text-xs font-bold text-white hover:bg-brand-hover">
              Browse Products
            </RouterLink>
          </div>

          <form v-if="returnOrderId" class="mt-4 space-y-3 rounded-lg bg-gray-50 p-4 border border-gray-200" @submit.prevent="submitRefund">
            <h3 class="font-bold text-ink">Return request for order #{{ returnOrderId }}</h3>
            <label class="block text-sm font-semibold text-ink">Eligible item
              <select v-model="refundItemId" required class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 font-normal">
                <option v-for="item in orderItems" :key="item.id" :value="String(item.id)">{{ item.product_name }} · {{ item.quantity }} item(s)</option>
              </select>
            </label>
            <label class="block text-sm font-semibold text-ink">Reason
              <textarea v-model.trim="refundReason" required rows="3" class="mt-1.5 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 font-normal" />
            </label>
            <div class="flex gap-2">
              <button class="rounded-lg bg-brand px-4 py-2.5 text-sm font-bold text-white" :disabled="!orderItems.length">Send request</button>
              <button type="button" class="rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-muted hover:bg-gray-50" @click="returnOrderId = ''">Cancel</button>
            </div>
          </form>
        </template>
        <template v-else-if="section === 'addresses'">
          <div class="flex items-center justify-between gap-3"><h2 class="text-lg font-bold text-ink">Saved addresses</h2><button class="rounded-lg bg-brand px-3 py-2 text-xs font-bold text-white" type="button" @click="addressFormOpen = !addressFormOpen">{{ addressFormOpen ? 'Cancel' : 'Add address' }}</button></div>
          <form v-if="addressFormOpen" class="mt-4 grid gap-3 rounded-lg bg-gray-50 p-4 sm:grid-cols-2" @submit.prevent="saveAddress">
            <label class="text-xs font-semibold text-ink sm:col-span-2">Street address<input v-model.trim="addressForm.address" required class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal" /></label>
            <label class="relative text-xs font-semibold text-ink">Country<input v-model.trim="addressForm.country_name" type="text" autocomplete="country-name" required placeholder="Type or choose a country" class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal" @focus="countrySuggestionsOpen = true" @input="onCountryInput" @keydown.esc="countrySuggestionsOpen = false" /><div v-if="countrySuggestionsOpen && countrySuggestions.length" class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg"><button v-for="country in countrySuggestions" :key="country.id" type="button" class="block w-full px-3 py-2 text-left text-sm font-normal hover:bg-gray-50" @mousedown.prevent="selectCountry(country)">{{ country.name }}</button></div></label>
            <label class="text-xs font-semibold text-ink">State<select v-model="addressForm.state_id" required :disabled="!addressForm.country_id || statesLoading" class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal disabled:bg-gray-100" @change="loadCities"><option value="">{{ statesLoading ? 'Loading states…' : 'Choose state' }}</option><option v-for="state in states" :key="state.id" :value="state.id">{{ state.name }}</option></select><span v-if="addressForm.country_id && !statesLoading && !states.length" class="mt-1 block font-normal text-red-600">No states are configured for this country.</span></label>
            <label class="text-xs font-semibold text-ink">City<select v-model="addressForm.city_id" required :disabled="!addressForm.state_id || citiesLoading" class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal disabled:bg-gray-100"><option value="">{{ citiesLoading ? 'Loading cities…' : 'Choose city' }}</option><option v-for="city in cities" :key="city.id" :value="city.id">{{ city.name }}</option></select><span v-if="addressForm.state_id && !citiesLoading && !cities.length" class="mt-1 block font-normal text-red-600">No cities are configured for this state.</span></label>
            <label class="text-xs font-semibold text-ink">Postal code<input v-model.trim="addressForm.postal_code" required class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal" /></label>
            <label class="text-xs font-semibold text-ink">Phone<input v-model.trim="addressForm.phone" required class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-normal" /></label>
            <div class="sm:col-span-2"><button class="rounded-lg bg-brand px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50" :disabled="busy">{{ busy ? 'Saving…' : 'Save address' }}</button></div>
          </form>
          <div v-if="addresses.length" class="mt-4 grid gap-3 sm:grid-cols-2">
            <article v-for="(address, index) in addresses" :key="address.id || index" class="rounded-lg border border-gray-100 p-4 text-sm text-muted">
              <p class="font-semibold text-ink">{{ address.address || 'Shipping address' }}</p>
              <p class="mt-1">{{ [address.city_name, address.state_name, address.country_name, address.postal_code].filter(Boolean).join(', ') }}</p>
              <p v-if="address.phone" class="mt-1">{{ address.phone }}</p>
              <div class="mt-3 flex items-center gap-3"><span v-if="Number(address.set_default)" class="inline-flex rounded-full bg-brand-tint px-2.5 py-1 text-xs font-semibold text-brand">Default</span><button v-else class="text-xs font-semibold text-brand" type="button" @click="setDefaultAddress(address)">Make default</button><button class="text-xs font-semibold text-red-600" type="button" @click="deleteAddress(address)">Delete</button></div>
            </article>
          </div>
          <p v-else class="mt-4 rounded-lg bg-gray-50 p-5 text-sm text-muted">No saved addresses yet.</p>
        </template>
        <template v-else-if="section === 'wishlist'">
          <h2 class="text-lg font-bold text-ink">Saved items</h2>
          <div v-if="wishlist.length" class="mt-4 divide-y divide-gray-100">
            <article v-for="entry in wishlist" :key="entry.id" class="flex items-center gap-4 py-3">
              <img :src="resolveAssetUrl(entry.product?.thumbnail_image)" :alt="entry.product?.name" class="h-16 w-16 rounded-lg bg-gray-50 object-contain" />
              <div class="min-w-0 flex-1"><RouterLink :to="productRoute(entry.product)" class="font-semibold text-ink hover:text-brand">{{ entry.product?.name }}</RouterLink><p class="mt-1 text-sm text-muted">{{ entry.product?.base_price }}</p></div>
              <button class="text-xs font-semibold text-red-600" type="button" @click="removeSaved(entry)">Remove</button>
            </article>
          </div>
          <p v-else class="mt-4 rounded-lg bg-gray-50 p-5 text-sm text-muted">You have no saved items yet.</p>
        </template>
        <template v-else-if="section === 'wallet'">
          <h2 class="text-lg font-bold text-ink">Wallet</h2>
          <div class="mt-4 rounded-xl bg-brand-tint p-5"><p class="text-sm text-muted">Current balance</p><p class="mt-1 text-2xl font-extrabold text-brand">{{ wallet.balance }}</p><p class="mt-1 text-xs text-muted">Last recharged: {{ wallet.last_recharged || '—' }}</p></div>
          <button class="mt-4 rounded-lg bg-brand px-4 py-2.5 text-sm font-bold text-white" type="button" @click="rechargeOpen = !rechargeOpen">{{ rechargeOpen ? 'Close wallet top up' : 'Add funds' }}</button>
          <form v-if="rechargeOpen" class="mt-4 grid gap-3 rounded-lg bg-gray-50 p-4 sm:grid-cols-[1fr_1fr_auto]" @submit.prevent="startWalletRecharge">
            <label class="text-xs font-semibold text-ink">Amount<input v-model="rechargeAmount" required min="1" step="0.01" type="number" class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-normal" /></label>
            <label class="text-xs font-semibold text-ink">Payment method<select v-model="rechargeType" required class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-normal"><option v-for="method in walletPaymentTypes" :key="method.payment_type_key" :value="method.payment_type_key">{{ method.name }}</option></select></label>
            <button class="self-end rounded-lg bg-brand px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50" :disabled="busy">{{ busy ? 'Starting…' : 'Continue' }}</button>
            <p v-if="rechargeMessage" class="text-sm text-red-700 sm:col-span-3" role="alert">{{ rechargeMessage }}</p>
          </form>
          <h3 class="mt-6 font-bold text-ink">Recent activity</h3>
          <div v-if="walletHistory.length" class="mt-2 divide-y divide-gray-100"><div v-for="(entry, index) in walletHistory" :key="index" class="flex justify-between py-3 text-sm"><span>{{ entry.payment_method }} · {{ entry.date }}</span><span class="font-semibold">{{ entry.amount }}</span></div></div>
          <p v-else class="mt-3 text-sm text-muted">No wallet activity yet.</p>
        </template>
        <template v-else-if="section === 'points'">
          <h2 class="text-lg font-bold text-ink">Club points</h2>
          <div v-if="clubPoints.length" class="mt-4 divide-y divide-gray-100"><div v-for="point in clubPoints" :key="point.id" class="flex flex-wrap items-center justify-between gap-3 py-3"><span><strong class="text-ink">{{ point.points }} points</strong><span class="ml-2 text-xs text-muted">{{ point.date }}</span></span><button v-if="!Number(point.convert_status)" class="rounded-lg bg-brand px-3 py-2 text-xs font-bold text-white" type="button" @click="convertPoints(point)">Convert to wallet</button><span v-else class="text-xs font-semibold text-emerald-700">Converted</span></div></div>
          <p v-else class="mt-4 text-sm text-muted">No club points yet.</p>
        </template>
        <template v-else-if="section === 'refunds'">
          <h2 class="text-lg font-bold text-ink">Refund requests</h2>
          <div v-if="refundRequests.length" class="mt-4 divide-y divide-gray-100"><div v-for="request in refundRequests" :key="request.id" class="flex flex-wrap justify-between gap-3 py-3 text-sm"><span><strong class="text-ink">{{ request.product_name || request.order_code }}</strong><span class="ml-2 text-muted">{{ request.date }}</span></span><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ request.refund_label }}</span></div></div>
          <p v-else class="mt-4 rounded-lg bg-gray-50 p-5 text-sm text-muted">No refund requests. Contact support if an item from your order needs attention.</p>
        </template>
        <template v-else>
          <h2 class="text-lg font-bold text-ink">Profile settings</h2>
          <form class="mt-4 max-w-lg space-y-4" @submit.prevent="saveProfile">
            <label class="flex items-center gap-4 text-sm font-semibold text-ink">
              <img v-if="user.avatar_original || user.avatar" :src="resolveAssetUrl(user.avatar_original || user.avatar)" alt="Profile" class="h-16 w-16 rounded-full bg-gray-100 object-cover"/>
              <span v-else class="grid h-16 w-16 place-items-center rounded-full bg-brand-tint text-xl font-bold text-brand">{{ (user.name || 'U').slice(0, 1) }}</span>
              <span>Profile photo<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="mt-1 block w-full text-xs font-normal text-muted" @change="uploadAvatar" /></span>
            </label>
            <label class="block text-sm font-semibold text-ink">Full name
              <input v-model.trim="profileName" required class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
            </label>
            <label class="block text-sm font-semibold text-ink">Phone number
              <input v-model.trim="profilePhone" placeholder="e.g. +8801700000000" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
            </label>
            <label class="block text-sm font-semibold text-ink">Email address
              <input :value="user.email" disabled class="mt-1.5 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal text-muted outline-none" />
            </label>
            <label class="block text-sm font-semibold text-ink">New password <span class="font-normal text-muted">(leave blank to keep current)</span>
              <input v-model="profilePassword" minlength="6" type="password" autocomplete="new-password" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
            </label>
            <label v-if="profilePassword" class="block text-sm font-semibold text-ink">Confirm new password
              <input v-model="profilePasswordConfirm" minlength="6" type="password" autocomplete="new-password" class="mt-1.5 w-full rounded-lg border border-gray-200 px-3 py-2.5 font-normal outline-none focus:border-brand" />
            </label>
            <button class="rounded-lg bg-brand px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-hover disabled:opacity-60" :disabled="busy">{{ busy ? 'Saving…' : 'Save changes' }}</button>
          </form>
        </template>
      </div>
    </div>
  </section>
</template>
