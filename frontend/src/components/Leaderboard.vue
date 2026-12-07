<template>
    <div
        class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
    >
        <table class="w-full table-auto">
            <thead
                class="border-b border-zinc-200 bg-zinc-50 text-xs font-medium tracking-wide text-zinc-500 uppercase dark:border-zinc-800 dark:bg-zinc-900"
            >
                <tr>
                    <th scope="col" class="w-16 py-3 pr-3 pl-4 text-left sm:pl-6">Rank</th>
                    <th scope="col" class="px-3 py-3 text-left">Person</th>
                    <th scope="col" class="hidden px-3 py-3 text-right md:table-cell">Received</th>
                    <th scope="col" class="hidden py-3 pr-4 pl-3 text-right md:table-cell sm:pr-6">
                        Sent
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <tr
                    v-for="(user, index) in users"
                    :key="user.id"
                    class="transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/50"
                >
                    <td
                        class="py-3 pr-3 pl-4 text-sm font-medium whitespace-nowrap text-zinc-500 tabular-nums sm:pl-6"
                    >
                        <span v-if="index === 0" class="text-xl">🥇</span>
                        <span v-else-if="index === 1" class="text-xl">🥈</span>
                        <span v-else-if="index === 2" class="text-xl">🥉</span>
                        <span v-else class="pl-1.5">{{ index + 1 }}</span>
                    </td>
                    <td class="px-3 py-3 text-sm whitespace-nowrap">
                        <div class="flex items-center gap-3">
                            <img
                                class="h-9 w-9 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
                                :src="user.slack_picture"
                            />
                            <span class="overflow-hidden font-medium text-ellipsis">
                                {{ user.slack_name }}
                            </span>
                        </div>
                    </td>
                    <td
                        class="hidden px-3 py-3 text-right text-sm whitespace-nowrap tabular-nums md:table-cell"
                    >
                        {{ user.received_count ?? 0 }}
                    </td>
                    <td
                        class="hidden py-3 pr-4 pl-3 text-right text-sm whitespace-nowrap tabular-nums md:table-cell sm:pr-6"
                    >
                        {{ user.sent_count ?? 0 }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useStore } from 'vuex';

const store = useStore();

const users = computed(() => store.getters.leaderboard);
</script>
