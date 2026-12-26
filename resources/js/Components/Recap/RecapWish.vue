<script setup>
import { computed } from 'vue';
import { Back, Refresh } from '@element-plus/icons-vue';

const props = defineProps({
    recap: { type: Object, required: true },
});

const emit = defineEmits(['restart', 'close']);

const nextYear = computed(() => Number(props.recap.year ?? new Date().getFullYear()) + 1);
const firstName = computed(() => props.recap.user?.first_name || '');

const wishes = [
    { emoji: '💚', title: 'Finanzas saludables', text: 'Cuentas claras y un balance que crece contigo.' },
    { emoji: '🌱', title: 'Abundancia', text: 'Más oportunidades entrando y menos fugas de dinero.' },
    { emoji: '✨', title: 'Salud', text: 'Porque el mejor rendimiento es sentirte bien.' },
];
</script>

<template>
    <section class="recap-slide recap-wish">
        <p class="recap-kicker">Nos vemos en {{ nextYear }}</p>

        <h2 class="recap-wish__title">
            {{ firstName ? `${firstName}, que` : 'Que' }} el {{ nextYear }} te traiga
            <span class="recap-title__accent">lo mejor</span>
        </h2>

        <ul class="recap-wish__list">
            <li v-for="wish in wishes" :key="wish.title" class="recap-wish__item">
                <span class="recap-wish__emoji" role="img" aria-hidden="true">{{ wish.emoji }}</span>
                <span class="recap-wish__copy">
                    <span class="recap-wish__name">{{ wish.title }}</span>
                    <span class="recap-wish__text">{{ wish.text }}</span>
                </span>
            </li>
        </ul>

        <p class="recap-wish__note">
            Gracias por ponerle números a tu año. Lo mejor apenas empieza.
        </p>

        <div class="recap-actions">
            <button type="button" class="recap-cta recap-cta--ghost" @click="emit('restart')">
                <el-icon :size="15"><Refresh /></el-icon>
                Ver de nuevo
            </button>
            <button type="button" class="recap-cta" @click="emit('close')">
                <el-icon :size="15"><Back /></el-icon>
                Volver al inicio
            </button>
        </div>
    </section>
</template>
