<script setup>
import { computed, ref, watch } from 'vue';
import { useHead } from '@unhead/vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { useAuth } from '../services/auth';
import { supportApi } from '../services/endpoints';
import { errorText, listOf } from '../services/products';

// frontend/user/support_ticket/index.blade.php and show.blade.php in one view:
// /support-tickets lists tickets, /support-tickets/:id shows one conversation.
const auth = useAuth();
const route = useRoute();
const router = useRouter();
const tickets = ref([]);
const ticket = ref(null);
const loading = ref(false);
const error = ref('');
const notice = ref('');
const formOpen = ref(false);
const form = ref({ subject: '', details: '' });
const reply = ref('');
const sending = ref(false);
const ticketId = computed(() => route.params.id);

useHead({ title: computed(() => (ticket.value ? `Ticket #${ticket.value.code}` : 'Support tickets') + ' — FlixShop') });

const statusStyles = { pending: 'bg-amber-50 text-amber-700', open: 'bg-sky-50 text-sky-700', solved: 'bg-emerald-50 text-emerald-700' };

async function load() {
  if (!auth.user.value) return;
  loading.value = true;
  error.value = '';
  try {
    if (ticketId.value) {
      const { data } = await supportApi.ticket(ticketId.value);
      ticket.value = data?.data || null;
    } else {
      ticket.value = null;
      const { data } = await supportApi.tickets();
      tickets.value = listOf(data);
    }
  } catch (problem) {
    error.value = errorText(problem);
  } finally {
    loading.value = false;
  }
}

async function createTicket() {
  sending.value = true;
  notice.value = '';
  try {
    const { data } = await supportApi.createTicket(form.value);
    form.value = { subject: '', details: '' };
    formOpen.value = false;
    notice.value = data?.message || 'Ticket sent.';
    await load();
  } catch (problem) {
    notice.value = errorText(problem);
  } finally {
    sending.value = false;
  }
}

async function sendReply() {
  if (!reply.value.trim()) return;
  sending.value = true;
  notice.value = '';
  try {
    await supportApi.reply(ticketId.value, { reply: reply.value.trim() });
    reply.value = '';
    await load();
  } catch (problem) {
    notice.value = errorText(problem);
  } finally {
    sending.value = false;
  }
}

watch([ticketId, () => auth.user.value?.id], load, { immediate: true });
</script>

<template>
  <section class="mx-auto max-w-4xl">
    <div v-if="!auth.user.value" class="rounded-xl bg-white p-8 text-center shadow-card">
      <p class="font-semibold text-ink">Sign in to contact support.</p>
      <RouterLink to="/account" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">Sign in</RouterLink>
    </div>

    <template v-else-if="ticketId">
      <button class="text-sm font-semibold text-brand" type="button" @click="router.push({ name: 'support-tickets' })">← All tickets</button>
      <div v-if="loading && !ticket" class="mt-4 h-64 animate-pulse rounded-xl bg-white" />
      <p v-else-if="error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
      <article v-else-if="ticket" class="mt-4 rounded-xl bg-white p-5 shadow-card">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
          <div>
            <p class="text-xs text-muted">Ticket #{{ ticket.code }} · {{ ticket.date }}</p>
            <h1 class="mt-1 text-xl font-bold text-ink">{{ ticket.subject }}</h1>
          </div>
          <span class="rounded-full px-3 py-1 text-xs font-semibold capitalize" :class="statusStyles[ticket.status] || 'bg-gray-100 text-muted'">{{ ticket.status || 'pending' }}</span>
        </header>
        <p class="mt-4 whitespace-pre-line text-sm text-ink">{{ ticket.details }}</p>
        <ol class="mt-5 space-y-3">
          <li v-for="item in [...ticket.replies].reverse()" :key="item.id" class="max-w-[85%] rounded-xl px-4 py-3 text-sm" :class="item.from_me ? 'ml-auto bg-brand-tint text-ink' : 'bg-gray-50 text-ink'">
            <p class="text-xs font-semibold text-muted">{{ item.from_me ? 'You' : item.user_name || 'Support' }} · {{ item.date }}</p>
            <p class="mt-1 whitespace-pre-line">{{ item.reply }}</p>
          </li>
        </ol>
        <form class="mt-5 flex flex-col gap-2 sm:flex-row" @submit.prevent="sendReply">
          <label class="sr-only" for="ticket-reply">Reply</label>
          <textarea id="ticket-reply" v-model="reply" class="min-h-20 flex-1 rounded-lg border border-gray-200 px-3 py-2 text-sm" placeholder="Write a reply" required />
          <button class="rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white hover:bg-brand-hover disabled:opacity-60 sm:self-end" type="submit" :disabled="sending">{{ sending ? 'Sending…' : 'Send' }}</button>
        </form>
        <p v-if="notice" class="mt-3 text-sm text-red-700" role="alert">{{ notice }}</p>
      </article>
    </template>

    <template v-else>
      <header class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 class="text-2xl font-extrabold text-ink">Support tickets</h1>
          <p class="mt-1 text-sm text-muted">Ask us anything about your orders or account.</p>
        </div>
        <button class="rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-hover" type="button" :aria-expanded="formOpen" @click="formOpen = !formOpen">{{ formOpen ? 'Cancel' : 'New ticket' }}</button>
      </header>
      <form v-if="formOpen" class="mb-5 space-y-3 rounded-xl bg-white p-5 shadow-card" @submit.prevent="createTicket">
        <label class="block text-sm font-semibold text-ink">Subject
          <input v-model="form.subject" class="mt-1.5 block w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-normal" maxlength="255" required />
        </label>
        <label class="block text-sm font-semibold text-ink">Details
          <textarea v-model="form.details" class="mt-1.5 block min-h-32 w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm font-normal" required />
        </label>
        <button class="rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-hover disabled:opacity-60" type="submit" :disabled="sending">{{ sending ? 'Sending…' : 'Send ticket' }}</button>
      </form>
      <p v-if="notice" class="mb-4 rounded-lg bg-brand-tint px-4 py-3 text-sm text-ink" role="status">{{ notice }}</p>
      <p v-if="error" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ error }}</p>
      <div v-if="loading" class="space-y-3"><div v-for="item in 3" :key="item" class="h-16 animate-pulse rounded-xl bg-white" /></div>
      <ul v-else-if="tickets.length" class="divide-y divide-gray-100 rounded-xl bg-white shadow-card">
        <li v-for="item in tickets" :key="item.id">
          <RouterLink :to="{ name: 'support-ticket', params: { id: item.id } }" class="flex items-center justify-between gap-3 p-4 hover:bg-gray-50">
            <div class="min-w-0">
              <p class="truncate font-semibold text-ink">{{ item.subject }}</p>
              <p class="text-xs text-muted">#{{ item.code }} · {{ item.date }}</p>
            </div>
            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold capitalize" :class="statusStyles[item.status] || 'bg-gray-100 text-muted'">{{ item.status || 'pending' }}</span>
          </RouterLink>
        </li>
      </ul>
      <p v-else-if="!error" class="rounded-xl bg-white p-8 text-center text-sm text-muted">You have no support tickets.</p>
    </template>
  </section>
</template>
