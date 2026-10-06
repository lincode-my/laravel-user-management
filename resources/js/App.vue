<script setup>
import { watchEffect } from 'vue';
import { useRoute } from 'vue-router';
import AppShell from './components/AppShell.vue';
import ModalHost from './components/ModalHost.vue';
import ToastHost from './components/ToastHost.vue';
import { applyTheme, db, ui } from './store';

const route = useRoute();

watchEffect(() => {
    applyTheme();
    const title = ui.pageTitle || route.meta.title || 'Home';
    document.title = `${title} · ${db.settings.app.name}`;
});
</script>

<template>
    <AppShell v-if="!route.meta.guest">
        <router-view :key="route.path" />
    </AppShell>
    <router-view v-else />
    <ToastHost />
    <ModalHost />
</template>
