<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import StatusBadge from '../components/StatusBadge.vue';
import { PRESETS } from '../mock';
import { firstError } from '../api';
import { can, changePassword, currentRole, currentUser, db, effectiveCodes, fmtDate, fmtRel, initials, passwordRules, saveProfile, saveTheme, saveThemePreset, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();
const tabs = ['details', 'password', 'theme'];
const tab = ref(tabs.includes(route.query.tab) ? route.query.tab : 'details');
const me = computed(() => currentUser());
const role = computed(() => currentRole());
const held = computed(() => new Set(effectiveCodes()));
const form = computed(() => me.value);
const current = ref('');
const nextPassword = ref('');
const confirmPassword = ref('');
const rules = computed(() => passwordRules(nextPassword.value));

watch(tab, (value) => {
    ui.pageTitle = 'My Profile';
    if (route.query.tab !== value) router.replace({ query: { tab: value } });
}, { immediate: true });

watch(() => route.query.tab, (value) => {
    if (tabs.includes(value) && value !== tab.value) tab.value = value;
});

async function saveDetails() {
    if (!can('profile.update')) return;
    try {
        await saveProfile({
            first_name: me.value.first_name,
            last_name: me.value.last_name,
            email: me.value.email,
        });
        toast('Profile saved');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

async function savePassword() {
    if (!current.value) return toast('Enter your current password.', 'error');
    if (rules.value.some((rule) => !rule[1])) return toast('The new password does not meet the policy.', 'error');
    if (nextPassword.value !== confirmPassword.value) return toast('The two new passwords do not match.', 'error');
    try {
        await changePassword({
            current_password: current.value,
            password: nextPassword.value,
            password_confirmation: confirmPassword.value,
        });
        current.value = '';
        nextPassword.value = '';
        confirmPassword.value = '';
        toast('Password changed');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

async function pickPreset(name) {
    if (!can('profile.update')) return;
    try {
        await saveThemePreset(name || null);
        toast(name ? 'Your palette is now ' + name : 'Following the company default');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

async function pickMode(mode) {
    if (!can('profile.update')) return;
    try {
        await saveTheme({ theme_mode: mode });
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

const selectedMode = computed(() => me.value?.theme_mode || db.settings.theme.mode);

const policy = computed(() => {
    const security = db.settings.security;
    return [
        `at least ${security.pwd_min} characters`,
        security.pwd_upper ? 'one uppercase' : '',
        security.pwd_lower ? 'one lowercase' : '',
        security.pwd_digit ? 'one digit' : '',
        security.pwd_symbol ? 'one symbol' : '',
    ].filter(Boolean).join(', ');
});
</script>

<template>
    <div class="page-head">
        <div class="avatar profile-avatar">{{ initials(me) }}</div>
        <div>
            <h1>{{ me.first_name }} {{ me.last_name }}</h1>
            <div class="sub">{{ me.username }} · {{ role?.name }} · {{ held.size }} permissions</div>
        </div>
    </div>
    <div class="card form-card">
        <div class="tabs">
            <button type="button" :class="{ on: tab === 'details' }" @click="tab = 'details'">Details</button>
            <button type="button" :class="{ on: tab === 'password' }" @click="tab = 'password'">Change Password</button>
            <button type="button" :class="{ on: tab === 'theme' }" @click="tab = 'theme'">My Theme</button>
        </div>
        <template v-if="tab === 'details'">
            <div class="form-section">
                <div class="grid-2">
                    <div class="field"><label>First Name</label><input v-model="form.first_name" class="input" :disabled="!can('profile.update')"></div>
                    <div class="field"><label>Last Name</label><input v-model="form.last_name" class="input" :disabled="!can('profile.update')"></div>
                    <div class="field"><label>Username</label><input class="input" :value="me.username" readonly><div class="hint">Set at creation and never changed.</div></div>
                    <div class="field"><label>Email</label><input v-model="form.email" class="input" :disabled="!can('profile.update')"></div>
                    <div class="field"><label>Phone</label><input class="input mono" :value="me.country_code + ' ' + me.phone_number" readonly></div>
                    <div class="field"><label>Role</label><input class="input" :value="role?.name" readonly><div class="hint">Only an administrator can change your role.</div></div>
                </div>
            </div>
            <div class="meta-foot">
                <div><div class="k">Created At</div>{{ fmtDate(me.created_at, true) }}</div>
                <div><div class="k">Updated At</div>{{ fmtDate(me.updated_at, true) }}</div>
                <div><div class="k">Last Login</div>{{ fmtRel(me.last_login_at) }}</div>
                <div><div class="k">Status</div><StatusBadge :status="me.status" /></div>
            </div>
            <div v-if="can('profile.update')" class="form-foot"><button class="btn btn-primary" type="button" @click="saveDetails">Save changes</button></div>
        </template>
        <template v-else-if="tab === 'password'">
            <div class="form-section" style="max-width:460px">
                <div class="field"><label>Current password</label><input v-model="current" class="input" type="password"></div>
                <div class="field">
                    <label>New password</label>
                    <input v-model="nextPassword" class="input" type="password">
                    <ul class="rule-list">
                        <li v-for="rule in rules" :key="rule[0]" :style="{ color: rule[1] ? 'var(--color-success)' : 'var(--text-muted)' }">{{ rule[1] ? '✓' : '○' }} {{ rule[0] }}</li>
                    </ul>
                </div>
                <div class="field"><label>Confirm new password</label><input v-model="confirmPassword" class="input" type="password"></div>
                <div class="hint">Policy: {{ policy }}. The last {{ db.settings.security.pwd_history }} passwords cannot be reused.</div>
            </div>
            <div class="form-foot"><button class="btn btn-primary" type="button" @click="savePassword">Change password</button></div>
        </template>
        <template v-else-if="tab === 'theme'">
            <div v-if="db.settings.theme.lock" class="empty">
                <h3>Theme is locked</h3>
                <p>An administrator has locked the console to the company palette, so there is nothing to choose here.</p>
            </div>
            <template v-else>
                <div class="form-section">
                    <h3>Pick your palette</h3>
                    <p style="font-size:13px;color:var(--text-muted);margin:0 0 14px">One click. Your choice applies to you only; leave it on <b>Company default</b> to follow whatever the company sets.</p>
                    <div class="presets">
                        <button class="preset" :class="{ on: !me.theme_preset }" type="button" @click="pickPreset('')">
                            <span class="swatches">
                                <i :style="{ background: db.settings.theme.primary }"></i>
                                <i :style="{ background: db.settings.theme.accent }"></i>
                                <i :style="{ background: db.settings.theme.sidebar_bg }"></i>
                                <i :style="{ background: db.settings.theme.content_bg, border: '1px solid var(--border)' }"></i>
                            </span>
                            <span class="pname">Company default</span>
                        </button>
                        <button v-for="(preset, name) in PRESETS" :key="name" class="preset" :class="{ on: me.theme_preset === name }" type="button" @click="pickPreset(name)">
                            <span class="swatches">
                                <i :style="{ background: preset.primary }"></i>
                                <i :style="{ background: preset.accent }"></i>
                                <i :style="{ background: preset.sidebar_bg }"></i>
                                <i :style="{ background: preset.content_bg, border: '1px solid var(--border)' }"></i>
                            </span>
                            <span class="pname">{{ name }}</span>
                        </button>
                    </div>
                </div>
                <div class="form-section">
                    <h3>Mode</h3>
                    <div class="mode-row">
                        <button v-for="mode in ['light', 'dark', 'system']" :key="mode" class="btn" :class="{ 'btn-primary': selectedMode === mode }" type="button" @click="pickMode(mode)">
                            {{ mode[0].toUpperCase() + mode.slice(1) }}
                        </button>
                    </div>
                </div>
            </template>
        </template>
    </div>
</template>
