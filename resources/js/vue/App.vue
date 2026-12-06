<script setup>
import SessionStatus from './components/SessionStatus.vue';
</script>

<template>
    <div class="courtsync-spa">
        <header class="spa-header">
            <a href="/" class="spa-brand">CourtSync</a>

            <nav aria-label="Navigation principale">
                <RouterLink :to="{ name: 'terrains' }">
                    Terrains
                </RouterLink>

                <SessionStatus />
            </nav>
        </header>

        <main class="spa-main">
            <RouterView />
        </main>
    </div>
</template>