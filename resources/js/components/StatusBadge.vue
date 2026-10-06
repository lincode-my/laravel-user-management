<script setup>
defineProps({
    status: { type: String, required: true },
});
</script>

<template>
    <span class="badge" :class="'badge-' + String(status).toLowerCase()">{{ status }}</span>
</template>
