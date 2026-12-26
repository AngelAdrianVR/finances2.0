<script setup>
const props = defineProps({
    recap: { type: Object, required: true },
});
</script>

<template>
    <section class="recap-slide recap-personality">
        <p class="recap-kicker">Tu personalidad financiera {{ recap.year }}</p>

        <span class="recap-personality__emoji" role="img" aria-hidden="true">
            {{ recap.personality.emoji }}
        </span>

        <h2 class="recap-personality__title">{{ recap.personality.title }}</h2>

        <p class="recap-personality__tagline">{{ recap.personality.tagline }}</p>

        <p class="recap-personality__description">{{ recap.personality.description }}</p>
    </section>
</template>
