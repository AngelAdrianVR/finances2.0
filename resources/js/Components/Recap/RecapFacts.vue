<script setup>
import { computed } from 'vue';

const props = defineProps({
    recap: { type: Object, required: true },
});

const facts = computed(() => props.recap.facts ?? []);
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">Datos que resumen tu año</p>

        <h2 class="recap-title">
            {{ recap.user.first_name || 'Tú' }}, este fue tu
            <span class="recap-title__accent">{{ recap.year }}</span>
        </h2>

        <div class="recap-facts">
            <article
                v-for="(fact, index) in facts"
                :key="fact.key"
                class="recap-fact"
                :style="{ '--fact-delay': `${index * 70}ms` }"
            >
                <span class="recap-fact__label">{{ fact.label }}</span>
                <span class="recap-fact__text">{{ fact.text }}</span>
            </article>
        </div>
    </section>
</template>
