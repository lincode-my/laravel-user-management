<script setup>
import { computed } from 'vue';

const props = defineProps({
    items: { type: Array, required: true },
});

const max = computed(() => Math.max(...props.items.map((item) => item.value), 0) || 1);
</script>

<template>
    <ul class="ranklist">
        <li v-for="item in items" :key="item.name">
            <span style="min-width:150px">{{ item.name }}</span>
            <span class="bar"><i :style="{ width: (item.value / max * 100) + '%' }"></i></span>
            <span class="n">{{ item.value }}</span>
        </li>
    </ul>
</template>
