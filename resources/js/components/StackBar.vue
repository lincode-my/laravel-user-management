<script setup>
import { computed } from 'vue';

const props = defineProps({
    parts: { type: Array, required: true },
});

const total = computed(() => props.parts.reduce((sum, part) => sum + part.value, 0) || 1);
</script>

<template>
    <div>
        <div class="stackbar">
            <i v-for="part in parts" :key="part.name" :style="{ width: (part.value / total * 100) + '%', background: part.color }" :title="`${part.name}: ${part.value}`"></i>
        </div>
        <div class="legend">
            <span v-for="part in parts" :key="part.name"><i :style="{ background: part.color }"></i>{{ part.name }} <b style="color:var(--text)">{{ part.value }}</b></span>
        </div>
    </div>
</template>
