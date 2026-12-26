<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Close, Headset, Mute } from '@element-plus/icons-vue';
import RecapCover from '@/Components/Recap/RecapCover.vue';
import RecapTotals from '@/Components/Recap/RecapTotals.vue';
import RecapPeak from '@/Components/Recap/RecapPeak.vue';
import RecapCategories from '@/Components/Recap/RecapCategories.vue';
import RecapMonthly from '@/Components/Recap/RecapMonthly.vue';
import RecapPaymentMethods from '@/Components/Recap/RecapPaymentMethods.vue';
import RecapLoans from '@/Components/Recap/RecapLoans.vue';
import RecapInvestments from '@/Components/Recap/RecapInvestments.vue';
import RecapPersonality from '@/Components/Recap/RecapPersonality.vue';
import RecapFacts from '@/Components/Recap/RecapFacts.vue';
import RecapWish from '@/Components/Recap/RecapWish.vue';
import RecapConfetti from '@/Components/Recap/RecapConfetti.vue';
import RecapMoneyRain from '@/Components/Recap/RecapMoneyRain.vue';

const RECAP_MUSIC_SRC = '/music/moodmode-no-copyright-music-201745.mp3';
const MUSIC_MUTED_KEY = 'recap_music_muted';
const MUSIC_VOLUME = 0.45;

const props = defineProps({
    recap: { type: Object, required: true },
});

const current = ref(0);
const direction = ref('next');

const audioRef = ref(null);
const musicMuted = ref(readMutedPreference());
const musicPlaying = ref(false);
let fadeFrame = null;

function readMutedPreference() {
    try {
        return localStorage.getItem(MUSIC_MUTED_KEY) === '1';
    } catch {
        return false;
    }
}

function persistMutedPreference() {
    try {
        localStorage.setItem(MUSIC_MUTED_KEY, musicMuted.value ? '1' : '0');
    } catch {
        // Private mode may block storage; the toggle still works for this session.
    }
}

function fadeVolumeTo(target, duration = 1400) {
    const el = audioRef.value;

    if (!el) {
        return;
    }

    if (fadeFrame) {
        cancelAnimationFrame(fadeFrame);
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.volume = target;
        return;
    }

    const from = el.volume;
    const startedAt = performance.now();

    const step = (now) => {
        const progress = Math.min((now - startedAt) / duration, 1);

        el.volume = from + (target - from) * progress;

        if (progress < 1) {
            fadeFrame = requestAnimationFrame(step);
        }
    };

    fadeFrame = requestAnimationFrame(step);
}

async function startMusic() {
    const el = audioRef.value;

    if (!el || musicMuted.value) {
        return;
    }

    try {
        el.volume = 0;
        await el.play();
        musicPlaying.value = true;
        fadeVolumeTo(MUSIC_VOLUME);
    } catch {
        // Autoplay can be blocked until the first interaction; resumeOnGesture retries.
        musicPlaying.value = false;
    }
}

function toggleMusic() {
    const el = audioRef.value;

    if (!el) {
        return;
    }

    if (!musicMuted.value && !el.paused) {
        musicMuted.value = true;
        el.muted = true;
        persistMutedPreference();
        return;
    }

    musicMuted.value = false;
    el.muted = false;
    persistMutedPreference();

    if (el.paused) {
        startMusic();
    }
}

function resumeOnGesture(event) {
    const el = audioRef.value;

    if (!el || musicMuted.value || !el.paused) {
        return;
    }

    if (event?.target?.closest?.('.recap-header__music')) {
        return;
    }

    startMusic();
}

function hasMonthlyActivity() {
    return (props.recap.monthly?.months ?? []).some((month) => month.income > 0 || month.outcome > 0);
}

function hasLoanActivity() {
    const loans = props.recap.loans ?? {};

    return (loans.given?.count ?? 0) > 0
        || (loans.received?.count ?? 0) > 0
        || (loans.payments_total ?? 0) > 0;
}

const slides = computed(() => {
    const list = [
        { key: 'cover', component: RecapCover },
        { key: 'totals', component: RecapTotals },
    ];

    if (props.recap.peak) {
        list.push({ key: 'peak', component: RecapPeak });
    }

    if ((props.recap.categories?.outcome?.length ?? 0) > 0 || (props.recap.categories?.income?.length ?? 0) > 0) {
        list.push({ key: 'categories', component: RecapCategories });
    }

    if (hasMonthlyActivity()) {
        list.push({ key: 'monthly', component: RecapMonthly });
    }

    if ((props.recap.payment_methods?.outcome?.length ?? 0) > 0) {
        list.push({ key: 'payment-methods', component: RecapPaymentMethods });
    }

    if (hasLoanActivity()) {
        list.push({ key: 'loans', component: RecapLoans });
    }

    if ((props.recap.investments?.count ?? 0) > 0) {
        list.push({ key: 'investments', component: RecapInvestments });
    }

    list.push({ key: 'personality', component: RecapPersonality });
    list.push({ key: 'facts', component: RecapFacts });
    list.push({ key: 'wish', component: RecapWish });

    return list;
});

const currentSlide = computed(() => slides.value[current.value] ?? slides.value[0]);
const isLast = computed(() => current.value >= slides.value.length - 1);

const slideHandlers = computed(() => {
    if (currentSlide.value.key === 'cover') {
        return { start: next };
    }

    if (currentSlide.value.key === 'wish') {
        return { restart, close };
    }

    return {};
});

function clamp(index) {
    return Math.min(Math.max(index, 0), slides.value.length - 1);
}

function goTo(index, dir = 'next') {
    const target = clamp(index);

    if (target === current.value) {
        return;
    }

    direction.value = target > current.value ? 'next' : 'prev';
    current.value = target;
}

function next() {
    goTo(current.value + 1);
}

function prev() {
    goTo(current.value - 1, 'prev');
}

function restart() {
    direction.value = 'prev';
    current.value = 0;
}

function close() {
    router.visit(route('dashboard'));
}

function onKeydown(event) {
    if (event.key === 'ArrowRight' || event.key === 'ArrowDown' || event.key === 'PageDown') {
        event.preventDefault();
        next();
    } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp' || event.key === 'PageUp') {
        event.preventDefault();
        prev();
    } else if (event.key === 'Escape') {
        close();
    } else if (event.key === ' ' && event.target === document.body) {
        event.preventDefault();
        isLast.value ? close() : next();
    }
}

let touchStartX = 0;
let touchStartY = 0;

function onTouchStart(event) {
    touchStartX = event.changedTouches[0].clientX;
    touchStartY = event.changedTouches[0].clientY;
}

function onTouchEnd(event) {
    const deltaX = event.changedTouches[0].clientX - touchStartX;
    const deltaY = event.changedTouches[0].clientY - touchStartY;

    if (Math.abs(deltaX) < 50 || Math.abs(deltaX) < Math.abs(deltaY)) {
        return;
    }

    deltaX < 0 ? next() : prev();
}

onMounted(() => {
    document.body.classList.add('recap-open');
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('pointerdown', resumeOnGesture);
    startMusic();
});

onBeforeUnmount(() => {
    document.body.classList.remove('recap-open');
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('pointerdown', resumeOnGesture);

    if (fadeFrame) {
        cancelAnimationFrame(fadeFrame);
    }

    const el = audioRef.value;

    if (el) {
        el.pause();
        el.currentTime = 0;
    }
});
</script>

<template>
    <Head :title="`Recap ${recap.year}`" />

    <div class="recap-shell">
        <div class="recap-backdrop" aria-hidden="true">
            <span class="recap-orb recap-orb--one" />
            <span class="recap-orb recap-orb--two" />
            <span class="recap-orb recap-orb--three" />
            <span class="recap-grain" />
        </div>

        <RecapConfetti v-if="currentSlide.key === 'cover'" />
        <RecapMoneyRain v-if="currentSlide.key === 'wish'" />

        <header class="recap-header">
            <span class="recap-header__brand">Recap {{ recap.year }}</span>

            <div class="recap-progress" role="progressbar" :aria-valuenow="current + 1" :aria-valuemax="slides.length">
                <span
                    v-for="(slide, index) in slides"
                    :key="slide.key"
                    class="recap-progress__segment"
                    :class="{ 'is-active': index <= current, 'is-current': index === current }"
                />
            </div>

            <button
                type="button"
                class="recap-header__music"
                :class="{ 'is-playing': musicPlaying && !musicMuted }"
                :title="musicMuted ? 'Activar música' : 'Silenciar música'"
                :aria-label="musicMuted ? 'Activar música' : 'Silenciar música'"
                :aria-pressed="!musicMuted"
                @click="toggleMusic"
            >
                <el-icon :size="17">
                    <Mute v-if="musicMuted" />
                    <Headset v-else />
                </el-icon>
                <span v-if="musicPlaying && !musicMuted" class="recap-header__equalizer" aria-hidden="true">
                    <i /><i /><i />
                </span>
            </button>

            <button type="button" class="recap-header__close" title="Cerrar recap (Esc)" aria-label="Cerrar recap" @click="close">
                <el-icon :size="18"><Close /></el-icon>
            </button>
        </header>

        <audio
            ref="audioRef"
            class="recap-audio"
            :src="RECAP_MUSIC_SRC"
            loop
            preload="auto"
            @play="musicPlaying = true"
            @pause="musicPlaying = false"
        />

        <main class="recap-stage" @touchstart="onTouchStart" @touchend="onTouchEnd">
            <Transition :name="`recap-slide-${direction}`" mode="out-in">
                <component
                    :is="currentSlide.component"
                    :key="currentSlide.key"
                    v-bind="{ recap }"
                    v-on="slideHandlers"
                />
            </Transition>
        </main>

        <footer class="recap-footer">
            <button
                type="button"
                class="recap-nav recap-nav--ghost"
                :disabled="current === 0"
                aria-label="Anterior"
                @click="prev"
            >
                <el-icon :size="16"><ArrowLeft /></el-icon>
                Anterior
            </button>

            <span class="recap-footer__counter">{{ current + 1 }} / {{ slides.length }}</span>

            <button type="button" class="recap-nav" :disabled="isLast" aria-label="Siguiente" @click="next">
                Siguiente
                <el-icon :size="16"><ArrowRight /></el-icon>
            </button>
        </footer>
    </div>
</template>
