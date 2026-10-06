<script setup>
import { computed } from 'vue';
import { icons } from '../icons';

const props = defineProps({
    name: { type: String, required: true },
    size: { type: Number, default: 18 },
});

const svg = computed(() => `<svg width="${props.size}" height="${props.size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${icons[props.name] || ''}</svg>`);
</script>

<template>
    <span class="ico" v-html="svg"></span>
</template>
