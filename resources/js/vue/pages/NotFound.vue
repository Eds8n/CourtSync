<template>
    <section class="spa-message">
        <h1>Page introuvable</h1>
        <p>Cette adresse ne correspond à aucune page.</p>

        <RouterLink :to="{ name: 'terrains' }">
            Revenir aux terrains
        </RouterLink>
    </section>
</template>