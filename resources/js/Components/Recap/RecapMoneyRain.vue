<script setup>
const pieces = Array.from({ length: 14 }, (_, index) => ({
    id: index,
    kind: index % 2 === 0 ? 'recap-money--coin' : 'recap-money--bill',
    style: {
        '--x': `${5 + Math.random() * 90}%`,
        '--drift': `${Math.round((Math.random() - 0.5) * 120)}px`,
        '--duration': `${(9 + Math.random() * 7).toFixed(2)}s`,
        '--delay': `${(-Math.random() * 12).toFixed(2)}s`,
        '--tilt-start': `${Math.round((Math.random() - 0.5) * 50)}deg`,
        '--tilt-end': `${Math.round((Math.random() - 0.5) * 80)}deg`,
        '--scale': `${(0.8 + Math.random() * 0.5).toFixed(2)}`,
    },
}));
</script>

<template>
    <div class="recap-money-layer" aria-hidden="true">
        <span
            v-for="piece in pieces"
            :key="piece.id"
            class="recap-money"
            :class="piece.kind"
            :style="piece.style"
        >
            <span class="recap-money__sign">$</span>
        </span>
    </div>
</template>
