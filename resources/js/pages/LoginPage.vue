<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { db, logActivity, openModal, save, toast } from '../store';

const router = useRouter();
const ident = ref('');
const password = ref('');
const show = ref(false);
const error = ref('');

const admin = db.users.find((user) => user.role_code === 'SUPER_ADMIN' && !user.deleted_at);
const viewer = db.users.find((user) => user.role_code === 'VIEWER' && user.status === 'Active' && !user.deleted_at);

function forgot(event) {
    event.preventDefault();
    openModal({
        title: 'Reset your password',
        body: 'In the real build this sends a reset link valid for 60 minutes. Nothing is sent in this UI preview.',
        confirm: 'Send link',
        onConfirm: () => toast('Reset link sent'),
    });
}

function submit() {
    const value = ident.value.trim().toLowerCase();
    if (!value) {
        error.value = 'Enter your username or email.';
        return;
    }
    const user = db.users.find((item) => !item.deleted_at && (item.username === value || item.email === value));
    if (!user) {
        error.value = 'No account matches that username or email.';
        return;
    }
    if (user.status !== 'Active') {
        error.value = `Your account is ${user.status.toLowerCase()}. Contact ${db.settings.app.support_email}.`;
        return;
    }
    db.session.user_id = user.id;
    db.session.view_as = user.role_code;
    save();
    logActivity('auth.login', 'Signed in');
    router.push('/dashboard');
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
                    <input id="ident" v-model="ident" class="input" autocomplete="username" placeholder="lin.cheng or lin.cheng@acme.example">
                </div>
                <div class="field">
                    <label for="pwd">Password <span class="req">*</span></label>
                    <div class="pwd-field">
                        <input id="pwd" v-model="password" class="input" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="••••••••">
                        <button class="btn btn-sm btn-ghost" type="button" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
                    </div>
                </div>
                <div class="login-actions">
                    <label class="switch"><input type="checkbox" checked><span>Remember me</span></label>
                    <a href="#" @click="forgot">Forgot password?</a>
                </div>
                <button class="btn btn-primary" style="width:100%;justify-content:center" type="submit">Sign in</button>
            </form>
            <p class="login-hint">
                <b>UI preview.</b> Any password works. Try <b>{{ admin?.username }}</b> (Super Administrator)
                or <b>{{ viewer?.username }}</b> (Viewer) to see the console change shape.
            </p>
        </div>
    </div>
</template>
