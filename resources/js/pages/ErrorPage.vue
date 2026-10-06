<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { currentRole, db } from '../store';

const route = useRoute();
const router = useRouter();
const denied = computed(() => route.meta.code === 403);
</script>

<template>
    <div class="error-page">
        <div v-if="denied">
            <div class="code">403</div>
            <h1 style="margin:8px 0">You do not have access to this page</h1>
            <p style="color:var(--text-muted);max-width:460px;margin:0 auto 6px">
                Your role, <b>{{ currentRole()?.name }}</b>, is missing the permission below. Ask an administrator to add it to your role.
            </p>
            <p v-if="route.query.need" class="mono" style="font-size:13px;margin:14px 0"><span class="tag">required</span> {{ route.query.need }}</p>
            <p style="font-size:12px;color:var(--text-muted)">Contact {{ db.settings.app.support_email }}</p>
            <div style="margin-top:20px;display:flex;gap:10px;justify-content:center">
                <RouterLink class="btn btn-primary" to="/dashboard">Back to dashboard</RouterLink>
                <button class="btn" type="button" @click="router.back()">Go back</button>
            </div>
        </div>
        <div v-else>
            <div class="code">404</div>
            <h1 style="margin:8px 0">We could not find that record</h1>
            <p style="color:var(--text-muted);max-width:420px;margin:0 auto">It may have been deleted, or the link is out of date.</p>
            <div style="margin-top:20px;display:flex;gap:10px;justify-content:center">
                <RouterLink class="btn btn-primary" to="/dashboard">Back to dashboard</RouterLink>
                <RouterLink class="btn" to="/users">User list</RouterLink>
            </div>
        </div>
    </div>
</template>
