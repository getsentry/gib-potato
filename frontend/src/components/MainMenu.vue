<template>
    <nav
        class="sticky top-0 z-20 border-b border-zinc-200 bg-white/80 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/80"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <div class="flex items-center gap-8">
                    <a href="/" class="flex shrink-0 items-center gap-2.5 font-semibold">
                        <img class="h-8 w-8 rounded-full" :src="logoUrl" alt="" />
                        GibPotato
                    </a>
                    <div class="hidden sm:flex sm:items-center sm:gap-1">
                        <RouterLink
                            to="/"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
                            :class="{
                                'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                                    $route.path === '/',
                            }"
                        >
                            Home
                        </RouterLink>
                        <RouterLink
                            to="/shop"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
                            :class="{
                                'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                                    $route.path === '/shop',
                            }"
                        >
                            Shop
                        </RouterLink>
                        <RouterLink
                            to="/collection"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
                            :class="{
                                'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                                    $route.path === '/collection',
                            }"
                        >
                            Collection
                        </RouterLink>
                    </div>
                </div>
                <div class="relative hidden sm:block">
                    <button
                        class="flex cursor-pointer items-center gap-2 rounded-full p-1 pr-3 text-sm font-medium transition-colors hover:bg-zinc-100 dark:hover:bg-zinc-800"
                        @click="menuOpen = !menuOpen"
                    >
                        <img
                            class="h-8 w-8 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
                            :src="user.slack_picture"
                        />
                        <span class="max-w-40 truncate">{{ user.slack_name }}</span>
                    </button>
                    <div
                        v-show="menuOpen === true"
                        class="absolute right-0 z-10 mt-2 w-48 origin-top-right rounded-xl border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        <RouterLink
                            to="/profile"
                            class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"
                            :class="{
                                'bg-zinc-100 dark:bg-zinc-800': $route.path === '/profile',
                            }"
                        >
                            Your Profile
                        </RouterLink>
                        <RouterLink
                            to="/settings"
                            class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"
                            :class="{
                                'bg-zinc-100 dark:bg-zinc-800': $route.path === '/settings',
                            }"
                        >
                            Settings
                        </RouterLink>
                        <a
                            href="/logout"
                            class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"
                        >
                            Sign out
                        </a>
                    </div>
                </div>
                <div class="-mr-2 flex sm:hidden">
                    <button
                        class="inline-flex cursor-pointer items-center justify-center rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800"
                        @click="menuOpen = !menuOpen"
                    >
                        <svg
                            v-show="menuOpen === false"
                            class="block h-6 w-6"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                            />
                        </svg>
                        <svg
                            v-show="menuOpen === true"
                            class="block h-6 w-6"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu, show/hide based on menu state. -->
        <div
            v-show="menuOpen === true"
            class="border-t border-zinc-200 sm:hidden dark:border-zinc-800"
        >
            <div class="space-y-1 px-2 pt-2 pb-3">
                <RouterLink
                    to="/"
                    class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                    :class="{
                        'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                            $route.path === '/',
                    }"
                >
                    Home
                </RouterLink>
                <RouterLink
                    to="/shop"
                    class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                    :class="{
                        'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                            $route.path === '/shop',
                    }"
                >
                    Shop
                </RouterLink>
                <RouterLink
                    to="/collection"
                    class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                    :class="{
                        'bg-amber-100! text-amber-900! dark:bg-amber-400/10! dark:text-amber-300!':
                            $route.path === '/collection',
                    }"
                >
                    Collection
                </RouterLink>
            </div>
            <div class="border-t border-zinc-200 pt-4 pb-3 dark:border-zinc-800">
                <div class="flex items-center px-5">
                    <div class="shrink-0">
                        <img
                            class="h-10 w-10 rounded-full ring-1 ring-zinc-200 dark:ring-zinc-700"
                            :src="user.slack_picture"
                        />
                    </div>
                    <div class="ml-3">
                        <div class="text-base font-medium">{{ user.slack_name }}</div>
                        <div class="text-sm text-zinc-500">
                            Joined
                            {{
                                new Date(user.created).toLocaleDateString('en-us', {
                                    year: 'numeric',
                                    month: 'short',
                                    day: 'numeric',
                                })
                            }}
                        </div>
                    </div>
                </div>
                <div class="mt-3 space-y-1 px-2">
                    <RouterLink
                        to="/profile"
                        class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                        :class="{
                            'bg-zinc-100! text-zinc-900! dark:bg-zinc-800! dark:text-zinc-50!':
                                $route.path === '/profile',
                        }"
                    >
                        Your Profile
                    </RouterLink>
                    <RouterLink
                        to="/settings"
                        class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                        :class="{
                            'bg-zinc-100! text-zinc-900! dark:bg-zinc-800! dark:text-zinc-50!':
                                $route.path === '/settings',
                        }"
                    >
                        Settings
                    </RouterLink>
                    <a
                        href="/logout"
                        class="block rounded-lg px-3 py-2 text-base font-medium text-zinc-600 dark:text-zinc-400"
                    >
                        Sign out
                    </a>
                </div>
            </div>
        </div>
    </nav>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useStore } from 'vuex';
import { RouterLink, useRoute } from 'vue-router';

const store = useStore();
const route = useRoute();

// Served by the backend from webroot/img, not bundled by Vite
const logoUrl = '/img/logo.png';

const user = computed(() => store.getters.user);
const menuOpen = ref(false);

// Close the menu on route changes
watch(
    () => route.fullPath,
    () => {
        menuOpen.value = false;
    },
);
</script>
