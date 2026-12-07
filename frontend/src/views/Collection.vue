<template>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight">Collection</h1>
        <p class="mt-1 text-sm text-zinc-500">Everything you purchased or received.</p>
    </div>
    <div v-if="collection.length" class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <div
            v-for="(item, index) in collection"
            :index="index"
            class="flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <div class="aspect-square w-full overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                <img class="h-full w-full object-cover object-center" :src="item.image_link" />
            </div>
            <div class="flex flex-1 flex-col p-4">
                <h3 class="font-semibold">{{ item.name }}</h3>
                <p class="mt-1 text-sm text-zinc-500">{{ item.description }}</p>
                <div
                    v-if="item.code"
                    class="mt-3 rounded-lg border-2 border-dashed border-amber-300 bg-amber-50 px-3 py-2 text-center dark:border-amber-400/40 dark:bg-amber-400/10"
                >
                    <p class="text-xs text-zinc-500">Your code</p>
                    <p class="font-mono text-sm font-semibold tracking-wider">{{ item.code }}</p>
                </div>
                <p class="mt-auto pt-3 text-xs text-zinc-500">
                    <template v-if="item.presentee_id === user.id">
                        Received
                        {{
                            new Date(item.created).toLocaleDateString('en-us', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric',
                            })
                        }}
                    </template>
                    <template v-else>
                        Purchased
                        {{
                            new Date(item.created).toLocaleDateString('en-us', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric',
                            })
                        }}
                    </template>
                </p>
            </div>
        </div>
    </div>
    <div
        v-else
        class="rounded-xl border border-dashed border-zinc-300 px-6 py-16 text-center dark:border-zinc-700"
    >
        <p class="text-3xl">🎁</p>
        <h2 class="mt-2 text-lg font-semibold">You didn't purchase or receive anything...</h2>
        <RouterLink
            to="/shop"
            class="mt-4 inline-flex rounded-lg bg-amber-200 px-4 py-2 text-sm font-semibold text-zinc-900 transition-colors hover:bg-amber-100"
        >
            Visit the shop
        </RouterLink>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useStore } from 'vuex';

const store = useStore();

const user = computed(() => store.getters.user);
const collection = computed(() => store.getters.collection);
</script>
