<script setup>
import { computed } from 'vue';
import { formatRecapCurrency, formatRecapPercent } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const outcomeCategories = computed(() => (props.recap.categories?.outcome ?? []).slice(0, 5));
const incomeCategories = computed(() => (props.recap.categories?.income ?? []).slice(0, 3));
const topCategory = computed(() => outcomeCategories.value[0] ?? null);
const maxPercentage = computed(() => Math.max(...outcomeCategories.value.map((item) => Number(item.percentage) || 0), 1));
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">A dónde se fue tu dinero</p>

        <h2 v-if="topCategory" class="recap-title">
            <span class="recap-title__accent">{{ topCategory.category }}</span>
            se llevó {{ formatRecapPercent(topCategory.percentage) }} de tus gastos
        </h2>

        <div v-if="outcomeCategories.length" class="recap-bars">
            <div v-for="(item, index) in outcomeCategories" :key="item.category" class="recap-bar">
                <div class="recap-bar__head">
                    <span class="recap-bar__name">{{ item.category }}</span>
                    <span class="recap-bar__value">{{ formatRecapCurrency(item.total) }}</span>
                </div>
                <div class="recap-bar__track">
                    <span
                        class="recap-bar__fill"
                        :style="{
                            '--bar-width': `${(Number(item.percentage) / maxPercentage) * 100}%`,
                            '--bar-delay': `${index * 90}ms`,
                        }"
                    />
                </div>
                <span class="recap-bar__meta">{{ formatRecapPercent(item.percentage) }} de tus gastos</span>
            </div>
        </div>

        <p v-else class="recap-note">Este año no registraste gastos. Un año tranquilo para tu cartera.</p>

        <p v-if="incomeCategories.length" class="recap-note">
            Tu mayor fuente de ingresos fue
            <strong>{{ incomeCategories[0].category }}</strong>
            ({{ formatRecapPercent(incomeCategories[0].percentage) }} del total).
        </p>
    </section>
</template>
