<template>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Leaderboard</h1>
        <p class="mt-1 text-sm text-zinc-500">Who's been gibbing and receiving the most potato</p>
    </div>
    <Filter />
    <Leaderboard />
</template>

<script setup>
import Filter from '@/components/Filter.vue';
import Leaderboard from '@/components/Leaderboard.vue';
</script>
