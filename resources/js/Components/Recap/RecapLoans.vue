<script setup>
import { computed } from 'vue';
import { formatRecapCurrency, formatRecapNumber } from '@/utils/recap';

const props = defineProps({
    recap: { type: Object, required: true },
});

const loans = computed(() => props.recap.loans ?? {});
const given = computed(() => loans.value.given ?? {});
const received = computed(() => loans.value.received ?? {});
</script>

<template>
    <section class="recap-slide">
        <p class="recap-kicker">Préstamos</p>

        <h2 class="recap-title">
            En {{ recap.year }} moviste
            <span class="recap-figure">{{ formatRecapCurrency(loans.payments_total) }}</span>
            en pagos de préstamos
        </h2>

        <div class="recap-grid recap-grid--two">
            <article class="recap-card">
                <span class="recap-card__label">Préstamos otorgados</span>
                <span class="recap-card__value">{{ formatRecapCurrency(given.amount) }}</span>
                <span class="recap-card__meta">
                    {{ formatRecapNumber(given.count) }} préstamo{{ given.count === 1 ? '' : 's' }} ·
                    {{ formatRecapNumber(given.active_count) }} en curso
                </span>
                <span class="recap-card__meta">
                    Recibiste {{ formatRecapCurrency(given.payments) }} en pagos este año
                </span>
            </article>

            <article class="recap-card">
                <span class="recap-card__label">Préstamos recibidos</span>
                <span class="recap-card__value">{{ formatRecapCurrency(received.amount) }}</span>
                <span class="recap-card__meta">
                    {{ formatRecapNumber(received.count) }} préstamo{{ received.count === 1 ? '' : 's' }} ·
                    {{ formatRecapNumber(received.active_count) }} en curso
                </span>
                <span class="recap-card__meta">
                    Pagaste {{ formatRecapCurrency(received.payments) }} este año
                </span>
            </article>
        </div>

        <div class="recap-chips">
            <span class="recap-chip">
                <span class="recap-chip__label">Intereses generados</span>
                <span class="recap-chip__value">{{ formatRecapCurrency(loans.interest_total) }}</span>
            </span>
            <span class="recap-chip">
                <span class="recap-chip__label">Préstamos nuevos</span>
                <span class="recap-chip__value">{{ formatRecapNumber(loans.new_loans) }}</span>
            </span>
        </div>
    </section>
</template>
