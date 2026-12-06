<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '../services/http';

const route = useRoute();
const terrain = ref(null);
const loading = ref(true);
const notFound = ref(false);
const error = ref('');
let derniereDemande = 0;

async function chargerTerrain(id) {
    const demande = ++derniereDemande;

    loading.value = true;
    terrain.value = null;
    notFound.value = false;
    error.value = '';

    try {
        const response = await api.get(
            `/terrains/${encodeURIComponent(id)}`
        );

        if (demande !== derniereDemande) return;

        terrain.value = response.data.data;
    } catch (exception) {
        if (demande !== derniereDemande) return;

        notFound.value = exception.response?.status === 404;

        if (!notFound.value) {
            error.value = 'Impossible de charger ce terrain.';
        }
    } finally {
        if (demande === derniereDemande) {
            loading.value = false;
        }
    }
}

watch(
    () => route.params.id,
    (id) => chargerTerrain(id),
    { immediate: true }
);
</script>

<template>
    <section>
        <RouterLink :to="{ name: 'terrains' }" class="spa-back">
            ← Retour aux terrains
        </RouterLink>

        <p v-if="loading" role="status">Chargement du terrain...</p>

        <div v-else-if="notFound" class="spa-message">
            <h1>Terrain introuvable</h1>
            <p>Ce terrain n’existe pas ou a été supprimé.</p>
        </div>

        <div v-else-if="error" role="alert" class="spa-message">
            <p>{{ error }}</p>
            <button @click="chargerTerrain(route.params.id)">
                Réessayer
            </button>
        </div>

        <article v-else-if="terrain" class="spa-detail">
            <p class="spa-badge">{{ terrain.type }}</p>
            <h1>{{ terrain.nom }}</h1>
            <p>{{ terrain.adresse }}</p>

            <img
                v-if="terrain.image_url"
                :src="terrain.image_url"
                :alt="terrain.nom"
                class="spa-detail-image"
            >

            <p v-if="terrain.proprietaire">
                Ajouté par {{ terrain.proprietaire.name }}
            </p>
        </article>
    </section>
</template>