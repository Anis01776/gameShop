<script setup>
import SessionStatus from './components/SessionStatus.vue';
</script>

<template>
    <nav>
        <RouterLink :to="{ name: 'jeux' }">Jeux</RouterLink>
        <SessionStatus />
    </nav>
    <main>
        <RouterView />
    </main>
</template>