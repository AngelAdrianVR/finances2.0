<script setup>
const COLORS = ['#7FD3D4', '#E8946B', '#FFD9BF', '#6FD39A', '#3B7DD8', '#F4F8F8'];

const pieces = Array.from({ length: 26 }, (_, index) => ({
    id: index,
    style: {
        '--x': `${Math.round(Math.random() * 100)}%`,
        '--drift': `${Math.round((Math.random() - 0.5) * 180)}px`,
        '--spin': `${Math.round((Math.random() > 0.5 ? 1 : -1) * (360 + Math.random() * 540))}deg`,
        '--duration': `${(5.5 + Math.random() * 4.5).toFixed(2)}s`,
        '--delay': `${(-Math.random() * 7).toFixed(2)}s`,
        '--color': COLORS[index % COLORS.length],
        '--size': `${6 + Math.round(Math.random() * 5)}px`,
        '--stretch': `${(Math.random() > 0.5 ? 1.9 : 1).toFixed(2)}`,
    },
}));
</script>

<template>
    <div class="recap-confetti" aria-hidden="true">
        <span
            v-for="piece in pieces"
            :key="piece.id"
            class="recap-confetti__piece"
            :style="piece.style"
        />
    </div>
</template>
