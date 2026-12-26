<script setup>
import { computed } from 'vue';
import { useAnimatedNumber } from '@/composables/useAnimatedNumber';
import { formatRecapCurrency, formatRecapNumber, formatRecapPercent } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const summary = computed(() => props.recap.summary ?? {});

const outcomeTotal = useAnimatedNumber(computed(() => Number(summary.value.outcome ?? 0)), { duration: 1500 });
const incomeTotal = useAnimatedNumber(computed(() => Number(summary.value.income ?? 0)), { duration: 1500, delay: 200 });
const netTotal = useAnimatedNumber(computed(() => Number(summary.value.net ?? 0)), { duration: 1500, delay: 350 });

const isNetPositive = computed(() => Number(summary.value.net ?? 0) >= 0);

const stats = computed(() => [
    { label: 'Tasa de ahorro', value: formatRecapPercent(summary.value.savings_rate) },
    { label: 'Movimientos registrados', value: formatRecapNumber(summary.value.movement_count) },
    { label: 'Gasto promedio mensual', value: formatRecapCurrency(summary.value.avg_monthly_outcome) },
    { label: 'Gasto promedio diario', value: formatRecapCurrency(summary.value.daily_average_outcome) },
]);
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">El panorama general</p>

        <h2 class="recap-title">
            En {{ recap.year }} gastaste
            <span class="recap-figure recap-figure--expense">{{ formatRecapCurrency(outcomeTotal) }}</span>
        </h2>

        <div class="recap-totals">
            <article class="recap-tile recap-tile--income">
                <span class="recap-tile__label">Ingresos</span>
                <span class="recap-tile__value">{{ formatRecapCurrency(incomeTotal) }}</span>
                <span class="recap-tile__meta">{{ formatRecapNumber(summary.income_count) }} ingresos registrados</span>
            </article>

            <article class="recap-tile recap-tile--expense">
                <span class="recap-tile__label">Gastos</span>
                <span class="recap-tile__value">{{ formatRecapCurrency(outcomeTotal) }}</span>
                <span class="recap-tile__meta">{{ formatRecapNumber(summary.outcome_count) }} gastos registrados</span>
            </article>

            <article class="recap-tile" :class="isNetPositive ? 'recap-tile--income' : 'recap-tile--expense'">
                <span class="recap-tile__label">Balance del año</span>
                <span class="recap-tile__value">{{ formatRecapCurrency(netTotal) }}</span>
                <span class="recap-tile__meta">
                    {{ isNetPositive ? 'Cerrar en verde sabe mejor' : 'Un año para recordar y ajustar' }}
                </span>
            </article>
        </div>

        <div class="recap-chips">
            <span v-for="stat in stats" :key="stat.label" class="recap-chip">
                <span class="recap-chip__label">{{ stat.label }}</span>
                <span class="recap-chip__value">{{ stat.value }}</span>
            </span>
        </div>
    </section>
</template>
