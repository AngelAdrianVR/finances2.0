<script setup>
import { computed } from 'vue';
import { formatRecapCurrency, formatRecapNumber } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const investments = computed(() => props.recap.investments ?? { count: 0, amount: 0, projected_annual_interest: 0 });
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">Inversiones</p>

        <h2 class="recap-title">
            Tienes
            <span class="recap-figure recap-figure--income">{{ formatRecapCurrency(investments.amount) }}</span>
            trabajando para ti
        </h2>

        <div class="recap-grid recap-grid--two">
            <article class="recap-card">
                <span class="recap-card__label">Inversiones activas</span>
                <span class="recap-card__value">{{ formatRecapNumber(investments.count) }}</span>
                <span class="recap-card__meta">Portafolios registrados en tu cuenta</span>
            </article>

            <article class="recap-card">
                <span class="recap-card__label">Rendimiento anual proyectado</span>
                <span class="recap-card__value recap-figure--income">
                    {{ formatRecapCurrency(investments.projected_annual_interest) }}
                </span>
                <span class="recap-card__meta">Con base en la tasa anual de cada inversión</span>
            </article>
        </div>
    </section>
</template>
