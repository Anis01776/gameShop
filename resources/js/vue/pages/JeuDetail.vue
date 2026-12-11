<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '../services/http';

const route = useRoute();
const jeu = ref(null);
const loading = ref(true);
const notFound = ref(false);
const errorMessage = ref('');

watch(() => route.params.id, async (id) => {
    loading.value = true;
    jeu.value = null;
    notFound.value = false;
    errorMessage.value = '';

    try {
        const reponse = await api.get(`/jeux/${id}`);
        if (id !== route.params.id) return;
        jeu.value = reponse.data.data;
    } catch (error) {
        if (id !== route.params.id) return;
        notFound.value = error.response?.status === 404;
        if (!notFound.value) {
            errorMessage.value = 'impossible de charger le jeu';
        }
    } finally {
        if (id === route.params.id) loading.value = false;
    }
}, { immediate: true });
</script>

<template>
    <p v-if="loading">Chargement...</p>
    <p v-else-if="notFound">Jeu Introuvable</p>
    <p v-else-if="errorMessage" role="alert">{{ errorMessage }}</p>
    <article v-else-if="jeu">
        <h1>{{ jeu.game_name }}</h1>
        <p>{{ jeu.price }}</p>
        <p>{{ jeu.description }}</p>
    </article>
</template>