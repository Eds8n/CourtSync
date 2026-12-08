<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../services/http';

const terrains = ref([]);
const loading = ref(true);
const error = ref('');
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);

async function chargerTerrains(numero = 1) {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get('/terrains', {
            params: { page: numero },
        });

        terrains.value = response.data.data;
        page.value = response.data.meta.current_page;
        lastPage.value = response.data.meta.last_page;
        total.value = response.data.meta.total;
    } catch {
        error.value = 'Impossible de charger les terrains. Réessayez.';
    } finally {
        loading.value = false;
    }
}

onMounted(() => chargerTerrains());
</script>

<template>
    <section>
        <p class="spa-eyebrow">Trouve ton prochain terrain</p>
        <h1>Les terrains sportifs</h1>

        <p v-if="loading" role="status">Chargement des terrains...</p>

        <div v-else-if="error" role="alert" class="spa-message">
            <p>{{ error }}</p>
            <button @click="chargerTerrains(page)">Réessayer</button>
        </div>

        <p v-else-if="terrains.length === 0" class="spa-message">
            Aucun terrain sur cette page.
        </p>

        <div v-else class="spa-grid">
            <article
                v-for="terrain in terrains"
                :key="terrain.id"
                class="spa-card"
            >
                <img
                    v-if="terrain.image_url"
                    :src="terrain.image_url"
                    :alt="terrain.nom"
                    loading="lazy"
                    class="spa-card-image"
                >

                <div v-else class="spa-placeholder">
                    Image non disponible
                </div>

                <div class="spa-card-content">
                    <p class="spa-badge">{{ terrain.type }}</p>

                    <h2>
                        <RouterLink
                            :to="{
                                name: 'terrain',
                                params: { id: terrain.id },
                            }"
                        >
                            {{ terrain.nom }}
                        </RouterLink>
                    </h2>

                    <p>{{ terrain.adresse }}</p>
                </div>
            </article>
        </div>

        <nav
            v-if="!loading && !error && lastPage > 1"
            aria-label="Pagination des terrains"
            class="spa-pagination"
        >
            <button
                :disabled="page <= 1"
                @click="chargerTerrains(page - 1)"
            >
                Précédent
            </button>

            <span>Page {{ page }} sur {{ lastPage }}</span>

            <button
                :disabled="page >= lastPage"
                @click="chargerTerrains(page + 1)"
            >
                Suivant
            </button>
        </nav>

        <p v-if="!loading && !error" class="spa-total">
            {{ total }} terrain(s) au total
        </p>
    </section>
</template>