<script setup>
import { computed } from 'vue';
import { useAnimatedNumber } from '@/composables/useAnimatedNumber';
import { formatRecapCurrency } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const peak = computed(() => props.recap.peak ?? null);
const peakTotal = useAnimatedNumber(computed(() => Number(peak.value?.total ?? 0)), { duration: 1400 });
</script>

<template>
    <section v-if="peak" class="recap-slide">
        <p class="recap-kicker">Tu día más caro</p>

        <h2 class="recap-title">
            El {{ peak.weekday.toLowerCase() }} {{ peak.label }} se llevó
            <span class="recap-figure recap-figure--expense">{{ formatRecapCurrency(peakTotal) }}</span>
        </h2>

        <div class="recap-grid recap-grid--two">
            <article class="recap-card">
                <span class="recap-card__label">El gasto que más pesó</span>
                <span class="recap-card__title">{{ peak.top_expense.concept }}</span>
                <span class="recap-card__meta">{{ peak.top_expense.category }}</span>
                <span class="recap-card__value recap-figure--expense">
                    {{ formatRecapCurrency(peak.top_expense.amount) }}
                </span>
            </article>

            <article class="recap-card">
                <span class="recap-card__label">Tu día más movido</span>
                <span class="recap-card__title">{{ peak.busiest_day.weekday }} {{ peak.busiest_day.label }}</span>
                <span class="recap-card__meta">
                    {{ peak.busiest_day.count }} movimiento{{ peak.busiest_day.count === 1 ? '' : 's' }} en un solo día
                </span>
                <span class="recap-card__value">{{ formatRecapCurrency(peak.busiest_day.total) }}</span>
            </article>
        </div>

        <p class="recap-note">
            Ese día acumulaste {{ peak.count }} gasto{{ peak.count === 1 ? '' : 's' }}.
            ¿Valió la pena? Eso lo sabes tú.
        </p>
    </section>
</template>
