<template>
    <MainMenu />
    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <RouterView />
    </main>
</template>

<script setup>
import MainMenu from '@/components/MainMenu.vue';
</script>
