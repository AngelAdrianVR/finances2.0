<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ElMessage } from 'element-plus';
import { ArrowLeft, InfoFilled, User } from '@element-plus/icons-vue';
import { format } from 'date-fns';
import PaymentIcon from '@/Components/MyComponents/Forms/PaymentIcon.vue';
import SplitParticipants from '@/Components/MyComponents/Forms/SplitParticipants.vue';
import { toDateInput } from '@/utils/date';
import {
    INCOME_CATEGORIES,
    INCOME_PAYMENT_METHODS,
    INCOME_PERIODICITIES,
} from '@/config/finance';
import axios from 'axios';

const props = defineProps({
    mode: { type: String, default: 'create' },
    income: { type: Object, default: null },
});

const isEdit = computed(() => props.mode === 'edit');

// Un ingreso compartido guarda solo la parte del creador, así que el formulario
// se inicializa con el monto total para no volver a dividir la parte ya dividida.
const initialAmount = props.income?.split_total_amount ?? props.income?.amount ?? null;

const form = useForm({
    amount: initialAmount,
    concept: props.income?.concept ?? null,
    category: props.income?.category ?? null,
    payment_method: props.income?.payment_method ?? null,
    created_at: toDateInput(props.income?.created_at, format(new Date(), 'yyyy-MM-dd')),
    description: props.income?.description ?? null,
    is_recurring_income: false,
    periodicity: null,
    split_enabled: props.income?.split_enabled ?? false,
    split_with: props.income?.split_with ?? [],
    split_amounts: props.income?.split_amounts ?? {},
});

const page = usePage();
const linkedUsers = ref([]);
const autoAdjustSplit = ref(true);

const currentUser = computed(() => page.props.auth?.user ?? null);

const splitParticipants = computed(() => {
    const participants = [];

    if (currentUser.value) {
        participants.push({
            id: currentUser.value.id,
            name: currentUser.value.name,
            email: currentUser.value.email,
            profile_photo_url: currentUser.value.profile_photo_url,
            isCreator: true,
        });
    }

    for (const user of linkedUsers.value) {
        if (form.split_with?.includes(user.id)) {
            participants.push({ ...user, isCreator: false });
        }
    }

    return participants;
});

const shortcuts = [
    { text: 'Hoy', value: new Date() },
    {
        text: 'Ayer',
        value: () => {
            const date = new Date();
            date.setDate(date.getDate() - 1);

            return date;
        },
    },
    {
        text: 'Hace una semana',
        value: () => {
            const date = new Date();
            date.setDate(date.getDate() - 7);

            return date;
        },
    },
];

const currency = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 2,
});

const parsedAmount = computed(() => {
    const value = Number(String(form.amount ?? '').replace(/[^\d.-]/g, ''));

    return Number.isFinite(value) ? value : 0;
});

const hasSplitParticipants = computed(() => Boolean(form.split_with?.length));

const ownShare = computed(() => {
    if (!form.split_enabled || !hasSplitParticipants.value) return null;

    const share = form.split_amounts?.[currentUser.value?.id];

    return share === undefined ? null : Number(share);
});

const amountHint = computed(() => {
    if (parsedAmount.value <= 0) return 'Ingresa el monto total de este ingreso.';

    if (ownShare.value !== null) {
        return `Se sumarán ${currency.format(ownShare.value)} a tu saldo disponible (tu parte).`;
    }

    return `Se sumarán ${currency.format(parsedAmount.value)} a tu saldo disponible.`;
});

const selectedMethod = computed(
    () => INCOME_PAYMENT_METHODS.find((method) => method.value === form.payment_method) ?? null
);

// A split needs at least one linked person and parts that add up to the total.
const splitIsValid = computed(() => {
    if (!form.split_enabled) return true;
    if (!hasSplitParticipants.value) return false;

    const assigned = Object.values(form.split_amounts ?? {}).reduce(
        (sum, value) => sum + Math.round((Number(value) || 0) * 100),
        0
    );

    return Math.round(parsedAmount.value * 100) === assigned;
});

watch(
    () => form.split_enabled,
    (value) => {
        if (!value) {
            form.split_with = [];
            form.split_amounts = {};
        }
    }
);

watch(
    () => form.split_with?.length,
    (count) => {
        if (!count) form.split_amounts = {};
    }
);

async function fetchLinkedUsers() {
    try {
        const { data } = await axios.get(route('incomes.get-linked-users'));
        linkedUsers.value = data.linked_users ?? [];
    } catch (error) {
        console.error(error);
    }
}

function formatThousands(value) {
    return `${value ?? ''}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function parseAmount(value) {
    return `${value ?? ''}`.replace(/[^\d.]/g, '');
}

function submit() {
    if (form.processing) return;

    if (!splitIsValid.value) {
        ElMessage.error(
            hasSplitParticipants.value
                ? 'La suma de las partes debe ser igual al monto total.'
                : 'Selecciona al menos una persona para dividir el monto.'
        );

        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () =>
            ElMessage.success(
                isEdit.value ? 'Ingreso actualizado correctamente.' : 'Ingreso registrado correctamente.'
            ),
    };

    if (isEdit.value) {
        form.put(route('incomes.update', props.income.id), options);

        return;
    }

    form.post(route('incomes.store'), options);
}

function cancel() {
    window.history.back();
}

onMounted(fetchLinkedUsers);
</script>

<template>
    <div class="form-shell">
        <!-- Heading -->
        <header class="form-shell__bar">
            <button type="button" class="form-back" :title="'Volver'" @click="cancel">
                <el-icon :size="16"><ArrowLeft /></el-icon>
            </button>

            <div class="form-shell__heading">
                <p class="form-shell__eyebrow">Transacciones · Ingresos</p>
                <h1 class="form-shell__title">
                    {{ isEdit ? 'Editar ingreso' : 'Registrar ingreso' }}
                </h1>
            </div>

            <span v-if="income?.automatically_created" class="category-tag tone-success form-shell__badge">
                Generado automáticamente
            </span>
        </header>

        <!-- Panel -->
        <section class="form-panel">
            <div class="form-panel__body">
                <el-form
                    :model="form"
                    label-position="top"
                    class="income-form"
                    @submit.prevent="submit"
                >
                    <!-- Amount -->
                    <div class="form-amount-block">
                        <el-form-item label="Monto" :error="form.errors.amount" class="form-item--amount">
                            <el-input
                                v-model="form.amount"
                                class="amount-input"
                                inputmode="decimal"
                                placeholder="0.00"
                                :formatter="formatThousands"
                                :parser="parseAmount"
                            >
                                <template #prefix>
                                    <span class="amount-input__symbol">$</span>
                                </template>
                                <template #suffix>
                                    <span class="amount-input__currency">MXN</span>
                                </template>
                            </el-input>
                        </el-form-item>
                        <p class="form-hint">{{ amountHint }}</p>
                    </div>

                    <!-- Concept -->
                    <el-form-item label="Concepto" :error="form.errors.concept">
                        <el-input
                            v-model="form.concept"
                            maxlength="50"
                            show-word-limit
                            placeholder="Ej. Venta de ropa"
                        />
                    </el-form-item>

                    <div class="form-row form-row--2">
                        <!-- Date -->
                        <el-form-item label="Fecha" :error="form.errors.created_at">
                            <el-date-picker
                                v-model="form.created_at"
                                type="date"
                                value-format="YYYY-MM-DD"
                                format="DD MMM YYYY"
                                placeholder="Selecciona la fecha"
                                :shortcuts="shortcuts"
                                :clearable="false"
                                class="!w-full"
                            />
                        </el-form-item>

                        <!-- Payment method -->
                        <el-form-item label="Método de pago" :error="form.errors.payment_method">
                            <el-select
                                v-model="form.payment_method"
                                clearable
                                filterable
                                placeholder="Selecciona un método"
                                class="!w-full"
                            >
                                <template v-if="selectedMethod" #prefix>
                                    <PaymentIcon :name="selectedMethod.icon" :size="15" />
                                </template>
                                <el-option
                                    v-for="method in INCOME_PAYMENT_METHODS"
                                    :key="method.value"
                                    :label="method.label"
                                    :value="method.value"
                                >
                                    <span class="option-inline">
                                        <PaymentIcon :name="method.icon" :size="15" />
                                        {{ method.label }}
                                    </span>
                                </el-option>
                            </el-select>
                        </el-form-item>
                    </div>

                    <!-- Category -->
                    <el-form-item label="Categoría" :error="form.errors.category">
                        <el-select
                            v-model="form.category"
                            clearable
                            filterable
                            placeholder="Clasifica este ingreso"
                            class="!w-full"
                        >
                            <el-option
                                v-for="category in INCOME_CATEGORIES"
                                :key="category.value"
                                :label="category.label"
                                :value="category.value"
                                class="option-rich"
                            >
                                <span class="option-stacked">
                                    <span class="option-stacked__label">{{ category.label }}</span>
                                    <span class="option-stacked__hint">{{ category.hint }}</span>
                                </span>
                            </el-option>
                        </el-select>
                    </el-form-item>

                    <!-- Split -->
                    <div
                        v-if="linkedUsers.length"
                        class="switch-block"
                        :class="{ 'is-on': form.split_enabled }"
                    >
                        <div class="switch-block__main">
                            <span class="switch-block__icon">
                                <el-icon :size="16"><User /></el-icon>
                            </span>

                            <div class="switch-block__text">
                                <p>Dividir ingreso</p>
                                <span>Reparte el monto entre varias personas.</span>
                            </div>

                            <el-tooltip
                                content="El monto se dividirá entre ti y las personas que elijas."
                                placement="top"
                            >
                                <el-icon class="switch-block__info" :size="15"><InfoFilled /></el-icon>
                            </el-tooltip>

                            <el-switch v-model="form.split_enabled" />
                        </div>

                        <el-collapse-transition>
                            <div v-show="form.split_enabled" class="switch-block__extra">
                                <el-form-item label="Dividir con" :error="form.errors['split_with.0'] ?? form.errors.split_with">
                                    <el-select
                                        v-model="form.split_with"
                                        filterable
                                        multiple
                                        placeholder="Selecciona personas vinculadas"
                                        class="!w-full"
                                    >
                                        <el-option
                                            v-for="user in linkedUsers"
                                            :key="user.id"
                                            :label="user.name"
                                            :value="user.id"
                                        >
                                            <span class="option-inline option-inline--user">
                                                <img :src="user.profile_photo_url" :alt="user.name" class="option-avatar" />
                                                <span>{{ user.name }}</span>
                                                <span class="option-muted">{{ user.email }}</span>
                                            </span>
                                        </el-option>
                                    </el-select>
                                </el-form-item>

                                <SplitParticipants
                                    v-if="hasSplitParticipants"
                                    v-model:amounts="form.split_amounts"
                                    v-model:auto-adjust="autoAdjustSplit"
                                    :total="parsedAmount"
                                    :participants="splitParticipants"
                                    :error="form.errors.split_amounts"
                                />

                                <p v-else class="split-empty">
                                    Selecciona al menos una persona para dividir el monto.
                                </p>
                            </div>
                        </el-collapse-transition>
                    </div>

                    <p v-if="!linkedUsers.length" class="form-hint form-hint--inline">
                        <Link :href="route('settings.index')" class="switch-block__link">Vincula personas</Link>
                        en Configuraciones para poder dividir ingresos.
                    </p>

                    <!-- Recurring -->
                    <div class="switch-block" :class="{ 'is-on': form.is_recurring_income }">
                        <div class="switch-block__main">
                            <span class="switch-block__icon">
                                <PaymentIcon name="refresh" :size="16" />
                            </span>

                            <div class="switch-block__text">
                                <p>Ingreso recurrente</p>
                                <span>Se programa automáticamente en tu calendario.</span>
                            </div>

                            <el-tooltip
                                content="Registra este ingreso una vez y el sistema creará las siguientes ocurrencias."
                                placement="top"
                            >
                                <el-icon class="switch-block__info" :size="15"><InfoFilled /></el-icon>
                            </el-tooltip>

                            <el-switch v-model="form.is_recurring_income" />
                        </div>

                        <el-collapse-transition>
                            <div v-show="form.is_recurring_income" class="switch-block__extra">
                                <el-form-item label="Frecuencia" :error="form.errors.periodicity">
                                    <el-select v-model="form.periodicity" placeholder="Selecciona la frecuencia" class="!w-full">
                                        <el-option
                                            v-for="periodicity in INCOME_PERIODICITIES"
                                            :key="periodicity.value"
                                            :label="periodicity.label"
                                            :value="periodicity.value"
                                            class="option-rich"
                                        >
                                            <span class="option-stacked">
                                                <span class="option-stacked__label">{{ periodicity.label }}</span>
                                                <span class="option-stacked__hint">{{ periodicity.hint }}</span>
                                            </span>
                                        </el-option>
                                    </el-select>
                                </el-form-item>
                            </div>
                        </el-collapse-transition>
                    </div>

                    <!-- Description -->
                    <el-form-item label="Descripción" :error="form.errors.description">
                        <el-input
                            v-model="form.description"
                            type="textarea"
                            :rows="2"
                            maxlength="255"
                            show-word-limit
                            resize="none"
                            placeholder="Notas adicionales (opcional)"
                        />
                    </el-form-item>
                </el-form>
            </div>

            <footer class="form-panel__footer">
                <div class="form-actions">
                    <el-button @click="cancel">Cancelar</el-button>
                    <el-button
                        type="primary"
                        :loading="form.processing"
                        :disabled="!splitIsValid"
                        @click="submit"
                    >
                        {{ isEdit ? 'Guardar cambios' : 'Registrar ingreso' }}
                    </el-button>
                </div>
            </footer>
        </section>
    </div>
</template>
