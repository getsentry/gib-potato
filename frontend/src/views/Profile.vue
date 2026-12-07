<template>
    <div class="mb-8 flex items-center gap-4">
        <img
            class="h-16 w-16 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
            :src="user.slack_picture"
        />
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Hey {{ user.slack_name }} 👋</h1>
            <p class="mt-1 text-sm text-zinc-500">I hope you're having a potastic day!</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <p class="text-sm text-zinc-500">Left to gib today</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums">{{ user.potato_left_today }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                Resets in {{ user.potato_reset_in_hours }}h {{ user.potato_reset_in_minutes }}m
            </p>
        </div>
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <p class="text-sm text-zinc-500">Gibbed</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums">{{ user.sent_count ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                Since
                {{
                    new Date(user.created).toLocaleDateString('en-us', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric',
                    })
                }}
            </p>
        </div>
        <div
            class="rounded-xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
        >
            <p class="text-sm text-zinc-500">Received</p>
            <p class="mt-1 text-3xl font-semibold tabular-nums">
                {{ user.received_count ?? 0 }}
            </p>
            <p class="mt-1 text-xs text-zinc-500">
                Since
                {{
                    new Date(user.created).toLocaleDateString('en-us', {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric',
                    })
                }}
            </p>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-2 text-sm text-zinc-500">
        <span v-if="user.progression">
            Your current potato level is
            <span
                class="ml-1 rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800 dark:bg-purple-500/15 dark:text-purple-300"
            >
                Level {{ user.progression.id }} ({{ user.progression.name }})
            </span>
        </span>
        <span v-if="user.progression">&middot;</span>
        <span> Time zone is set to <strong>{{ user.slack_time_zone }}</strong>. </span>
    </div>

    <div
        class="mt-8 rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
    >
        <h2 class="border-b border-zinc-200 px-5 py-4 font-semibold dark:border-zinc-800">
            Your activity in the last 30 days
        </h2>
        <ul v-if="messages.length" class="divide-y divide-zinc-100 dark:divide-zinc-800">
            <li v-for="(message, index) in messages" :key="index" class="px-5 py-4">
                <div class="flex gap-3">
                    <template v-if="message.sender_user_id === user.id">
                        <img
                            class="h-8 w-8 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
                            :src="message.received_user.slack_picture"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-4">
                                <h3 class="truncate text-sm font-medium">
                                    To {{ message.received_user.slack_name }}
                                </h3>
                                <p class="shrink-0 text-xs text-zinc-500">
                                    {{
                                        new Date(message.created).toLocaleDateString('en-us', {
                                            year: 'numeric',
                                            month: 'short',
                                            day: 'numeric',
                                        })
                                    }}
                                    &middot;
                                    {{
                                        new Date(message.created).toLocaleTimeString('en-us', {
                                            hour: '2-digit',
                                            minute: '2-digit',
                                        })
                                    }}
                                </p>
                            </div>
                            <p class="text-sm text-zinc-500">
                                You did gib <strong>{{ message.amount }}</strong> 🥔 to
                                {{ message.received_user.slack_name }}
                            </p>
                        </div>
                    </template>
                    <template v-if="message.receiver_user_id === user.id">
                        <img
                            class="h-8 w-8 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
                            :src="message.sent_user.slack_picture"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-4">
                                <h3 class="truncate text-sm font-medium">
                                    From {{ message.sent_user.slack_name }}
                                </h3>
                                <p class="shrink-0 text-xs text-zinc-500">
                                    {{
                                        new Date(message.created).toLocaleDateString('en-us', {
                                            year: 'numeric',
                                            month: 'short',
                                            day: 'numeric',
                                        })
                                    }}
                                    &middot;
                                    {{
                                        new Date(message.created).toLocaleTimeString('en-us', {
                                            hour: '2-digit',
                                            minute: '2-digit',
                                        })
                                    }}
                                </p>
                            </div>
                            <p class="text-sm text-zinc-500">
                                You did receive <strong>{{ message.amount }}</strong> 🥔 from
                                {{ message.sent_user.slack_name }}
                            </p>
                        </div>
                    </template>
                </div>
            </li>
        </ul>
        <p v-else class="px-5 py-8 text-center text-sm text-zinc-500">
            No potato activity in the last 30 days.
        </p>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useStore } from 'vuex';

import api from '@/api';

const store = useStore();

const user = computed(() => store.getters.user);
const messages = ref([]);

async function fetchMessages() {
    try {
        const response = await api.get('user/profile');
        messages.value = response.data;
    } catch (error) {
        console.log(error);
    }
}

onMounted(fetchMessages);
</script>
