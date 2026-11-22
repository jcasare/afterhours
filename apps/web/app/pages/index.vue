<script setup lang="ts">
const { data: meta, error } = await useAppMeta()

useHead({ title: () => meta.value?.name ?? '' })
</script>

<template>
  <main>
    <h1 v-if="meta">{{ meta.name }}</h1>
    <p v-else-if="error">The API is not reachable. Start it with <code>php artisan serve</code>.</p>
  </main>
</template>
