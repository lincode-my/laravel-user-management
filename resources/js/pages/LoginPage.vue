<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { request } from '../api';
import { db, firstError, openModal, signIn, toast } from '../store';

const router = useRouter();
const ident = ref('');
const password = ref('');
const remember = ref(true);
const show = ref(false);
const error = ref('');

function forgot(event) {
    event.preventDefault();
    if (!ident.value.trim()) {
        error.value = 'Enter your username or email.';
        return;
    }
    openModal({
        title: 'Reset your password',
        body: 'We will email a reset link that stays valid for 60 minutes.',
        confirm: 'Send link',
        onConfirm: async () => {
            try {
                const body = await request('POST', '/api/forgot-password', { login: ident.value.trim() });
                toast(body.message);
            } catch (err) {
                toast(firstError(err), 'error');
            }
        },
    });
}

async function submit() {
    error.value = '';
    if (!ident.value.trim()) {
        error.value = 'Enter your username or email.';
        return;
    }
    try {
        await signIn(ident.value.trim(), password.value, remember.value);
        router.push('/dashboard');
    } catch (err) {
        error.value = firstError(err);
    }
}
</script>

<template>
    <div class="login-wrap">
        <div class="login-card">
            <div class="brand-mark">{{ db.settings.app.short_name }}</div>
            <h1>{{ db.settings.app.name }}</h1>
            <p class="tagline">{{ db.settings.app.login_tagline }}</p>
            <div v-if="error" class="login-err">{{ error }}</div>
            <form novalidate @submit.prevent="submit">
                <div class="field">
                    <label for="ident">Username or Email <span class="req">*</span></label>
                    <input id="ident" v-model="ident" class="input" autocomplete="username" placeholder="admin or admin@example.com">
                </div>
                <div class="field">
                    <label for="pwd">Password <span class="req">*</span></label>
                    <div class="pwd-field">
                        <input id="pwd" v-model="password" class="input" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="••••••••">
                        <button class="btn btn-sm btn-ghost" type="button" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
                    </div>
                </div>
                <div class="login-actions">
                    <label class="switch"><input v-model="remember" type="checkbox"><span>Remember me</span></label>
                    <a href="#" @click="forgot">Forgot password?</a>
                </div>
                <button class="btn btn-primary" style="width:100%;justify-content:center" type="submit">Sign in</button>
            </form>
        </div>
    </div>
</template>
