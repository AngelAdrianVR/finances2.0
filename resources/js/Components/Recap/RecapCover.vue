<script setup>
import { computed } from 'vue';
import { ArrowRight, StarFilled } from '@element-plus/icons-vue';

const props = defineProps({
    recap: { type: Object, required: true },
});

const emit = defineEmits(['start']);

const firstName = computed(() => props.recap.user?.first_name || '');
</script>

<template>
    <section class="recap-slide recap-cover">
        <span class="recap-cover__chip">
            <el-icon :size="13"><StarFilled /></el-icon>
            Recap {{ recap.year }}
        </span>

        <h1 class="recap-cover__title">
            <span class="recap-cover__year">{{ recap.year }}</span>
            <span class="recap-cover__sub">tu año en números{{ firstName ? `, ${firstName}` : '' }}</span>
        </h1>

        <p class="recap-cover__hint">
            Un repaso a tus ingresos, gastos, préstamos e inversiones. Todo lo que hiciste con tu dinero, en un minuto.
        </p>

        <button type="button" class="recap-cta" @click="emit('start')">
            Comenzar
            <el-icon :size="16"><ArrowRight /></el-icon>
        </button>
    </section>
</template>
