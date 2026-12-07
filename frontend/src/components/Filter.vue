<template>
    <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div class="max-w-full overflow-x-auto">
            <div class="inline-flex gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                <button
                    class="cursor-pointer whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.range === 'all',
                    }"
                    @click="updateRangeFilter('all')"
                >
                    All Time
                </button>
                <button
                    class="cursor-pointer whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.range === 'year',
                    }"
                    @click="updateRangeFilter('year')"
                >
                    Last 365 Days
                </button>
                <button
                    class="cursor-pointer whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.range === 'quarter',
                    }"
                    @click="updateRangeFilter('quarter')"
                >
                    Current Quarter
                </button>
                <button
                    class="cursor-pointer whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.range === 'month',
                    }"
                    @click="updateRangeFilter('month')"
                >
                    Last 30 Days
                </button>
                <button
                    class="cursor-pointer whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.range === 'week',
                    }"
                    @click="updateRangeFilter('week')"
                >
                    Last 7 Days
                </button>
            </div>
        </div>
        <div>
            <div class="inline-flex gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                <button
                    class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.order === 'received',
                    }"
                    @click="updateOrderFilter('received')"
                >
                    Received
                </button>
                <button
                    class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-zinc-600 transition-colors hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-50"
                    :class="{
                        'bg-white! text-zinc-900! shadow-xs dark:bg-zinc-700! dark:text-zinc-50!':
                            filter.order === 'sent',
                    }"
                    @click="updateOrderFilter('sent')"
                >
                    Sent
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useStore } from 'vuex';

const store = useStore();

const filter = computed(() => store.getters.filter);

function updateRangeFilter(range) {
    store.dispatch('setRangeFilter', range);
    store.dispatch('getLeaderboard');
}

function updateOrderFilter(order) {
    store.dispatch('setOrderFilter', order);
    store.dispatch('getLeaderboard');
}
</script>
