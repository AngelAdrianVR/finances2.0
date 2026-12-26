<script setup>
import { computed } from 'vue';
import { formatRecapCompact, formatRecapCurrency } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const monthly = computed(() => props.recap.monthly ?? { months: [], highest_income_month: null, highest_outcome_month: null });
const months = computed(() => monthly.value.months ?? []);

const series = computed(() => [
    { name: 'Ingresos', data: months.value.map((month) => month.income) },
    { name: 'Gastos', data: months.value.map((month) => month.outcome) },
]);

const options = computed(() => ({
    chart: {
        type: 'bar',
        background: 'transparent',
        toolbar: { show: false },
        foreColor: '#9AA8A8',
        fontFamily: 'Inter, system-ui, sans-serif',
        animations: { enabled: true, speed: 700 },
    },
    colors: ['#2F9E5B', '#D64545'],
    plotOptions: {
        bar: {
            columnWidth: '58%',
            borderRadius: 5,
            borderRadiusApplication: 'end',
        },
    },
    dataLabels: { enabled: false },
    grid: {
        borderColor: 'rgba(255, 255, 255, 0.08)',
        strokeDashArray: 4,
        padding: { left: 0, right: 0 },
    },
    xaxis: {
        categories: months.value.map((month) => month.label.slice(0, 3)),
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { fontSize: '11px' } },
    },
    yaxis: {
        labels: {
            formatter: (value) => formatRecapCompact(value),
            style: { fontSize: '11px' },
        },
    },
    legend: { show: false },
    stroke: { show: false },
    tooltip: {
        theme: 'dark',
        y: { formatter: (value) => formatRecapCurrency(value) },
    },
}));
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">Tu año, mes a mes</p>

        <h2 class="recap-title">
            <template v-if="monthly.highest_outcome_month">
                <span class="recap-title__accent">{{ monthly.highest_outcome_month.label }}</span>
                fue tu mes más intenso en gastos
            </template>
            <template v-else>Así se movieron tus meses</template>
        </h2>

        <div class="recap-chart">
            <apexchart type="bar" height="240" :options="options" :series="series" />
        </div>

        <div class="recap-chips">
            <span v-if="monthly.highest_income_month" class="recap-chip">
                <span class="recap-chip__label">Mejor mes de ingresos</span>
                <span class="recap-chip__value">
                    {{ monthly.highest_income_month.label }} · {{ formatRecapCurrency(monthly.highest_income_month.total) }}
                </span>
            </span>
            <span v-if="monthly.highest_outcome_month" class="recap-chip">
                <span class="recap-chip__label">Mes con más gastos</span>
                <span class="recap-chip__value">
                    {{ monthly.highest_outcome_month.label }} · {{ formatRecapCurrency(monthly.highest_outcome_month.total) }}
                </span>
            </span>
        </div>
    </section>
</template>
