<script setup>
import { computed, ref, watch } from 'vue';
import { Refresh } from '@element-plus/icons-vue';

const props = defineProps({
    amounts: { type: Object, default: () => ({}) },
    total: { type: Number, default: 0 },
    participants: { type: Array, default: () => [] },
    autoAdjust: { type: Boolean, default: true },
    error: { type: String, default: null },
});

const emit = defineEmits(['update:amounts', 'update:autoAdjust']);

const currency = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2,
});

// Ids whose amount was typed by the user. The rest absorb the difference when
// the automatic adjustment is on, so a fixed part never gets overwritten.
const manualIds = ref(new Set());
const local = ref({});
const initialized = ref(false);

const ids = computed(() => props.participants.map((participant) => participant.id));
const totalCents = computed(() => toCents(props.total));
const assignedCents = computed(() =>
    ids.value.reduce((sum, id) => sum + toCents(local.value[id]), 0)
);
const remainingCents = computed(() => totalCents.value - assignedCents.value);
const isBalanced = computed(() => remainingCents.value === 0);
const autoAdjustModel = computed({
    get: () => props.autoAdjust,
    set: (value) => emit('update:autoAdjust', value),
});

function toCents(value) {
    return Math.round((Number(value) || 0) * 100);
}

function evenShares(targetIds, cents) {
    const shares = {};

    if (!targetIds.length) return shares;

    const safeCents = Math.max(0, cents);
    const base = Math.floor(safeCents / targetIds.length);
    let leftover = safeCents - base * targetIds.length;

    for (const id of targetIds) {
        const extra = leftover > 0 ? 1 : 0;
        leftover -= extra;
        shares[id] = (base + extra) / 100;
    }

    return shares;
}

function emitAmounts() {
    emit('update:amounts', { ...local.value });
}

/**
 * Gives the difference to the participants the user has not edited. When every
 * row is manual the amounts stay untouched and the summary reports the mismatch.
 */
function rebalance() {
    const autoIds = ids.value.filter((id) => !manualIds.value.has(id));

    if (!props.autoAdjust || autoIds.length === 0) {
        emitAmounts();

        return;
    }

    const pinnedCents = ids.value
        .filter((id) => manualIds.value.has(id))
        .reduce((sum, id) => sum + toCents(local.value[id]), 0);

    Object.assign(local.value, evenShares(autoIds, totalCents.value - pinnedCents));
    emitAmounts();
}

function syncParticipants() {
    const isFirstRun = !initialized.value;
    const next = {};

    for (const id of ids.value) {
        if (Object.prototype.hasOwnProperty.call(local.value, id)) {
            next[id] = local.value[id];
        } else if (isFirstRun && Object.prototype.hasOwnProperty.call(props.amounts, id)) {
            next[id] = Number(props.amounts[id]);
        } else {
            next[id] = 0;
        }
    }

    local.value = next;
    initialized.value = true;

    if (isFirstRun) {
        const storedCents = ids.value.reduce((sum, id) => sum + toCents(next[id]), 0);

        // Editing an existing split: keep the stored amounts when they still add up.
        if (totalCents.value > 0 && storedCents === totalCents.value) {
            emitAmounts();

            return;
        }
    }

    // The participant list changed: start from equal parts.
    manualIds.value = new Set();
    local.value = evenShares(ids.value, totalCents.value);
    emitAmounts();
}

function onInput(id, value) {
    local.value = { ...local.value, [id]: Number(value) || 0 };
    manualIds.value = new Set([...manualIds.value, id]);
    rebalance();
}

function applyEvenSplit() {
    manualIds.value = new Set();
    local.value = evenShares(ids.value, totalCents.value);
    emitAmounts();
}

function formatThousands(value) {
    return `${value ?? ''}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function parseAmount(value) {
    return `${value ?? ''}`.replace(/[^\d.]/g, '');
}

watch(ids, syncParticipants, { immediate: true });

watch(totalCents, () => {
    if (initialized.value) rebalance();
});

watch(
    () => props.autoAdjust,
    (value) => {
        if (value) rebalance();
    }
);
</script>

<template>
    <div class="split-people">
        <div v-for="person in participants" :key="person.id" class="split-person">
            <img :src="person.profile_photo_url" :alt="person.name" class="split-person__avatar" />

            <div class="split-person__text">
                <span class="split-person__name">
                    {{ person.name }}
                    <span v-if="person.isCreator" class="split-person__tag">Tú</span>
                </span>
                <span class="split-person__hint">{{ person.email }}</span>
            </div>

            <el-input
                class="split-person__input"
                inputmode="decimal"
                placeholder="0.00"
                :model-value="local[person.id]"
                :formatter="formatThousands"
                :parser="parseAmount"
                @update:model-value="(value) => onInput(person.id, value)"
            >
                <template #prefix>
                    <span class="split-person__symbol">$</span>
                </template>
            </el-input>
        </div>

        <div class="split-toolbar">
            <el-button size="small" :icon="Refresh" @click="applyEvenSplit">
                Partes iguales
            </el-button>

            <el-checkbox v-model="autoAdjustModel" size="small">
                Ajustar el resto automáticamente
            </el-checkbox>
        </div>

        <div class="split-summary" :class="isBalanced ? 'is-balanced' : 'is-unbalanced'">
            <div class="split-summary__row">
                <span>Asignado</span>
                <strong>{{ currency.format(assignedCents / 100) }} de {{ currency.format(totalCents / 100) }}</strong>
            </div>

            <p class="split-summary__state">
                <template v-if="isBalanced">El reparto coincide con el monto total.</template>
                <template v-else-if="remainingCents > 0">
                    Faltan {{ currency.format(remainingCents / 100) }} por asignar.
                </template>
                <template v-else>
                    Sobran {{ currency.format(Math.abs(remainingCents) / 100) }} sobre el monto total.
                </template>
            </p>
        </div>

        <p v-if="error" class="split-summary__error">{{ error }}</p>
    </div>
</template>
