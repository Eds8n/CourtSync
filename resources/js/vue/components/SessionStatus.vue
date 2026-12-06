<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../services/http';

const user = ref(null);
const loading = ref(true);
const error = ref(false);

async function chargerSession() {
    loading.value = true;
    error.value = false;

    try {
        const response = await api.get('/user');
        user.value = response.data.data;
    } catch (exception) {
        user.value = null;

        if (exception.response?.status !== 401) {
            error.value = true;
        }
    } finally {
        loading.value = false;
    }
}

onMounted(chargerSession);
</script>

<template>
    <span v-if="loading" role="status">Vérification du compte…</span>

    <span v-else-if="error" role="alert">
        Session indisponible.
        <button type="button" @click="chargerSession">
            Réessayer
        </button>
    </span>

    <template v-else-if="user">
        <span>Bonjour, {{ user.name }}</span>
        <a href="/compte">Mon compte</a>
    </template>

    <a v-else href="/connexion">Connexion</a>
</template>