<template>
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Shop</h1>
            <p class="mt-1 text-sm text-zinc-500">Treat yourself or a fellow Sentaur.</p>
        </div>
        <div
            class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-400/20 dark:bg-amber-400/10"
        >
            <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">
                You can spend up to {{ user.spendable_count ?? 0 }} 🥔
            </p>
            <p class="text-xs text-amber-800/80 dark:text-amber-200/70">
                Max spend is limited to 500 🥔 every three months
            </p>
        </div>
    </div>

    <div v-if="products.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div
            v-for="(product, index) in products"
            :index="index"
            class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="relative aspect-square w-full overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                <img class="h-full w-full object-cover object-center" :src="product.image_link" />
                <span
                    class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 text-sm font-semibold text-zinc-900 shadow-xs backdrop-blur"
                >
                    🥔 {{ product.price }}
                </span>
            </div>
            <div class="flex flex-1 flex-col p-4">
                <h3 class="font-semibold">{{ product.name }}</h3>
                <p class="mt-1 text-sm text-zinc-500">{{ product.description }}</p>
                <div class="mt-auto pt-4">
                    <p v-if="product.stock >= 1" class="mb-2 text-xs text-zinc-500">
                        {{ product.stock }} left in stock
                    </p>
                    <button
                        v-if="product.stock > 0"
                        class="w-full cursor-pointer rounded-lg bg-amber-200 px-4 py-2 text-sm font-semibold text-zinc-900 transition-colors hover:bg-amber-100"
                        @click="openModal(product)"
                    >
                        I want this
                    </button>
                    <button
                        v-else
                        class="w-full cursor-not-allowed rounded-lg bg-zinc-100 px-4 py-2 text-sm font-semibold text-zinc-400 dark:bg-zinc-800 dark:text-zinc-500"
                        disabled
                    >
                        Out of stock
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div
        v-else
        class="rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-700"
    >
        <p class="text-3xl">🛒</p>
        <h2 class="mt-2 text-lg font-semibold">Nothing available in the shop right now...</h2>
    </div>
    <div v-if="modalOpen === true" class="relative z-30">
        <div class="fixed inset-0 bg-zinc-950/60 backdrop-blur-sm"></div>

        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
                <div
                    class="relative w-full overflow-hidden rounded-2xl border border-zinc-200 bg-white p-5 text-left shadow-xl sm:max-w-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div
                        v-if="modalError"
                        class="mb-4 flex gap-3 rounded-lg bg-red-50 p-3 dark:bg-red-500/10"
                    >
                        <!-- Heroicon name: mini/x-circle -->
                        <svg
                            class="h-5 w-5 shrink-0 text-red-400"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <h3 class="text-sm font-medium text-red-800 dark:text-red-300">
                            {{ modalError }}
                        </h3>
                    </div>
                    <div class="flex items-center gap-4">
                        <img
                            class="h-20 w-20 shrink-0 rounded-lg object-cover object-center"
                            :src="product.image_link"
                        />
                        <div>
                            <h3 class="font-semibold">{{ product.name }}</h3>
                            <p class="mt-1 text-sm text-zinc-500">
                                {{ product.description }}
                            </p>
                        </div>
                    </div>
                    <div v-if="purchaseSuccess === false" class="mt-5">
                        <div
                            class="grid grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800"
                        >
                            <button
                                class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors dark:text-zinc-400"
                                :class="{
                                    'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                                        purchaseMode === 'myself',
                                }"
                                @click="purchaseMode = 'myself'"
                            >
                                For myself
                            </button>
                            <button
                                class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors dark:text-zinc-400"
                                :class="{
                                    'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                                        purchaseMode === 'someone-else',
                                }"
                                @click="purchaseMode = 'someone-else'"
                            >
                                For someone else
                            </button>
                        </div>
                        <div v-if="purchaseMode === 'someone-else'" class="mt-3 space-y-3">
                            <v-select
                                v-model="presentee"
                                :options="users"
                                label="slack_name"
                                placeholder="Who's the lucky one?"
                            >
                            </v-select>

                            <textarea
                                v-model="message"
                                class="block w-full rounded-lg border border-zinc-300 bg-white p-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-amber-400 focus:ring-2 focus:ring-amber-400/30 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-50 dark:placeholder:text-zinc-500"
                                rows="2"
                                placeholder="Write a nice little message..."
                            />
                        </div>
                    </div>
                    <div
                        v-if="purchaseSuccess === false"
                        class="mt-5 grid grid-cols-1 gap-3 sm:grid-flow-row-dense sm:grid-cols-2"
                    >
                        <button
                            v-if="user.spendable_count >= product.price"
                            class="inline-flex w-full cursor-pointer items-center justify-center rounded-lg bg-amber-200 px-4 py-2 text-sm font-semibold text-zinc-900 transition-colors hover:bg-amber-100 sm:col-start-2"
                            @click="purchase(product, presentee)"
                        >
                            Pay {{ product.price }}
                            <span class="ml-2" :class="{ 'animate-spin': loading }">🥔</span>
                        </button>
                        <button
                            v-else
                            class="inline-flex w-full cursor-not-allowed justify-center rounded-lg bg-zinc-100 px-4 py-2 text-sm font-semibold text-zinc-400 sm:col-start-2 dark:bg-zinc-800 dark:text-zinc-500"
                            disabled
                        >
                            Not enough 🥔
                        </button>
                        <button
                            class="inline-flex w-full cursor-pointer justify-center rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-900 transition-colors hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-50 dark:hover:bg-zinc-700"
                            :disabled="loading"
                            @click="closeModal"
                        >
                            Cancel
                        </button>
                    </div>
                    <div v-if="purchaseSuccess" class="mt-5">
                        <div
                            class="rounded-lg border-2 border-dashed border-amber-300 bg-amber-50 px-4 py-3 text-center dark:border-amber-400/40 dark:bg-amber-400/10"
                        >
                            <p class="text-xs text-zinc-500">Your code</p>
                            <p class="font-mono text-lg font-semibold tracking-wider">
                                {{ code }}
                            </p>
                        </div>
                        <button
                            class="mt-3 inline-flex w-full cursor-pointer justify-center rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-900 transition-colors hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-50 dark:hover:bg-zinc-700"
                            :disabled="loading"
                            @click="closeModal"
                        >
                            All set ✅
                        </button>
                    </div>
                    <div class="mt-5 text-center text-xs text-zinc-500">
                        <a href="/terms" target="_blank" class="underline">Terms & Conditions</a>
                        apply.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { useStore } from 'vuex';

import api from '@/api';

import 'vue-select/dist/vue-select.css';

const store = useStore();

const user = computed(() => store.getters.user);
const users = computed(() => store.getters.users.filter((el) => el.id !== store.getters.user.id));
const products = computed(() => store.getters.products);

const product = ref(null);
const presentee = ref(null);
const message = ref(null);
const modalOpen = ref(false);
const modalError = ref(null);
const purchaseMode = ref('myself');
const loading = ref(false);
const purchaseSuccess = ref(false);
const code = ref(null);

function openModal(selectedProduct) {
    product.value = selectedProduct;
    modalOpen.value = true;
    // Remove first to prevent duplicate event listeners
    document.removeEventListener('keydown', handleEscKey);
    document.addEventListener('keydown', handleEscKey);
}

function closeModal() {
    product.value = null;
    presentee.value = null;
    message.value = null;
    modalError.value = null;
    modalOpen.value = false;
    purchaseSuccess.value = false;
    code.value = null;
    purchaseMode.value = 'myself';
    document.removeEventListener('keydown', handleEscKey);
}

function handleEscKey(event) {
    if (event.key === 'Escape' && modalOpen.value) {
        closeModal();
    }
}

async function purchase() {
    loading.value = true;
    modalError.value = null;

    try {
        const response = await api.post('shop/purchase', {
            product_id: product.value.id,
            presentee_id: presentee.value?.id,
            message: message.value,
            purchase_mode: purchaseMode.value,
        });
        purchaseSuccess.value = true;
        code.value = response.data.code;

        await store.dispatch('getUser');
        await store.dispatch('getProducts');
        await store.dispatch('getCollection');
    } catch (error) {
        console.log(error);
        modalError.value = error.response.data.error;
    } finally {
        loading.value = false;
    }
}

onBeforeUnmount(() => {
    document.removeEventListener('keydown', handleEscKey);
});
</script>
