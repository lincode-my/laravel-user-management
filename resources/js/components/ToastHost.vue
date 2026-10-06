<script setup>
import { dismissToast, ui } from '../store';
</script>

<template>
    <div class="toasts">
        <div
            v-for="item in ui.toasts"
            :key="item.id"
            class="toast"
            :class="item.kind"
            @click="dismissToast(item.id)"
        >{{ item.message }}</div>
    </div>
</template>
