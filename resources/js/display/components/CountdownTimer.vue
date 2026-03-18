<template>
  <div :class="['font-mono font-bold tabular-nums', colorClass]">
    {{ formatted }}
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    createdAt: { type: String, required: true },
    preparationTime: { type: Number, required: true }, // minutes
    status: { type: String, required: true },
});

const remaining = ref(0);
let interval = null;

function compute() {
    const readyAt = new Date(props.createdAt).getTime() + props.preparationTime * 60_000;
    remaining.value = Math.max(0, Math.floor((readyAt - Date.now()) / 1000));
}

const formatted = computed(() => {
    if (props.status === 'ready') return 'PRONTO';
    const m = Math.floor(remaining.value / 60);
    const s = remaining.value % 60;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
});

const colorClass = computed(() => {
    if (props.status === 'ready') return 'text-green-400';
    if (remaining.value === 0) return 'text-red-400';
    if (remaining.value < 60) return 'text-yellow-400';
    return 'text-white';
});

onMounted(() => {
    compute();
    interval = setInterval(compute, 1000);
});
onUnmounted(() => clearInterval(interval));
</script>
