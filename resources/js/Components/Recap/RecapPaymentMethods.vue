<script setup>
import { computed } from 'vue';
import { formatRecapCurrency, formatRecapPercent } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const methods = computed(() => (props.recap.payment_methods?.outcome ?? []).slice(0, 4));
const topMethod = computed(() => methods.value[0] ?? null);
const maxPercentage = computed(() => Math.max(...methods.value.map((item) => Number(item.percentage) || 0), 1));
</script>

<template>
    <section v-if="topMethod" class="recap-slide">
        <p class="recap-kicker">Cómo pagaste</p>

        <h2 class="recap-title">
            <span class="recap-title__accent">{{ topMethod.method }}</span>
            fue tu forma favorita de pagar
        </h2>

        <div class="recap-bars">
            <div v-for="(item, index) in methods" :key="item.method" class="recap-bar">
                <div class="recap-bar__head">
                    <span class="recap-bar__name">{{ item.method }}</span>
                    <span class="recap-bar__value">{{ formatRecapCurrency(item.total) }}</span>
                </div>
                <div class="recap-bar__track">
                    <span
                        class="recap-bar__fill recap-bar__fill--primary"
                        :style="{
                            '--bar-width': `${(Number(item.percentage) / maxPercentage) * 100}%`,
                            '--bar-delay': `${index * 90}ms`,
                        }"
                    />
                </div>
                <span class="recap-bar__meta">{{ formatRecapPercent(item.percentage) }} de tus gastos</span>
            </div>
        </div>
    </section>
</template>
