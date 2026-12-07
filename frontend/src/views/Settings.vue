<template>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight">Settings</h1>
        <p class="mt-1 text-sm text-zinc-500">
            Set your notification preferences when the <code>@GibPotato</code> Slack bot should
            notify you.
        </p>
    </div>
    <div
        class="rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900"
    >
        <h2 class="border-b border-zinc-200 px-5 py-4 font-semibold dark:border-zinc-800">
            Notifications
        </h2>
        <ul role="list" class="divide-y divide-zinc-100 dark:divide-zinc-800">
            <li class="flex items-center justify-between gap-4 px-5 py-4">
                <div class="flex flex-col">
                    <p class="text-sm font-medium">Sent Notifications</p>
                    <p class="text-sm text-zinc-500" id="privacy-option-1-description">
                        Receive a notification when you sent someone a potato.
                    </p>
                </div>
                <button
                    type="button"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-zinc-200 transition-colors duration-200 ease-in-out dark:bg-zinc-700"
                    :class="{ 'bg-amber-300!': user.notifications.sent === true }"
                    @click="toggleSentNotifications"
                >
                    <span
                        class="inline-block h-5 w-5 translate-x-0 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                        :class="{ 'translate-x-5!': user.notifications.sent === true }"
                    >
                    </span>
                </button>
            </li>
            <li class="flex items-center justify-between gap-4 px-5 py-4">
                <div class="flex flex-col">
                    <p class="text-sm font-medium" id="privacy-option-2-label">
                        Received Notifications
                    </p>
                    <p class="text-sm text-zinc-500" id="privacy-option-2-description">
                        Receive a notification when someone sent you a potato.
                    </p>
                </div>
                <button
                    type="button"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-zinc-200 transition-colors duration-200 ease-in-out dark:bg-zinc-700"
                    :class="{ 'bg-amber-300!': user.notifications.received === true }"
                    @click="toggleReceivedNotifications"
                >
                    <span
                        class="inline-block h-5 w-5 translate-x-0 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                        :class="{ 'translate-x-5!': user.notifications.received === true }"
                    >
                    </span>
                </button>
            </li>
            <li class="flex items-center justify-between gap-4 px-5 py-4">
                <div class="flex flex-col">
                    <p class="text-sm font-medium" id="privacy-option-2-label">Too good to go 🌱</p>
                    <p class="text-sm text-zinc-500" id="privacy-option-2-description">
                        Receive a notification at the end of your work day if you have any leftover
                        potato.
                    </p>
                </div>
                <button
                    type="button"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-zinc-200 transition-colors duration-200 ease-in-out dark:bg-zinc-700"
                    :class="{ 'bg-amber-300!': user.notifications.too_good_to_go === true }"
                    @click="toggleTooGoodToGoNotifications"
                >
                    <span
                        class="inline-block h-5 w-5 translate-x-0 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                        :class="{
                            'translate-x-5!': user.notifications.too_good_to_go === true,
                        }"
                    >
                    </span>
                </button>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { useStore } from 'vuex';

const store = useStore();

const user = computed(() => store.getters.user);

function toggleSentNotifications() {
    store.dispatch('toggleSentNotifications');
}

function toggleReceivedNotifications() {
    store.dispatch('toggleReceivedNotifications');
}

function toggleTooGoodToGoNotifications() {
    store.dispatch('toggleTooGoodToGoNotifications');
}
</script>
