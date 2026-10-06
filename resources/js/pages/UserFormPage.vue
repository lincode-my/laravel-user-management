<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import { flagErrors, firstError } from '../api';
import { COUNTRIES } from '../mock';
import { can, db, fetchUser, flag, fmtDate, fmtRel, openModal, passwordRules, saveUser, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();
const isCreate = computed(() => route.name === 'user-create');
const viewOnly = computed(() => route.query.view === '1');
const record = computed(() => isCreate.value ? null : db.users.find((user) => user.id === Number(route.params.id)));
const skipLeave = ref(false);
const dirty = ref(false);
const errors = reactive({});
const password = ref('');
const confirmPassword = ref('');

const blank = () => ({
    username: '',
    first_name: '',
    last_name: '',
    email: '',
    country: '+60|MY',
    phone_number: '',
    role_code: db.roles.find((role) => role.status === 'Active' && role.code === 'USER')?.code
        || db.roles.find((role) => role.status === 'Active' && !role.is_system)?.code
        || db.roles.find((role) => role.status === 'Active')?.code
        || '',
    status: 'Pending',
});

const form = reactive(blank());

function fill() {
    const user = record.value;
    Object.assign(form, user ? {
        username: user.username,
        first_name: user.first_name,
        last_name: user.last_name,
        email: user.email,
        country: `${user.country_code}|${user.country_iso}`,
        phone_number: user.phone_number,
        role_code: user.role_code,
        status: user.status,
    } : blank());
    password.value = '';
    confirmPassword.value = '';
    dirty.value = false;
    Object.keys(errors).forEach((key) => delete errors[key]);
    queueMicrotask(() => { dirty.value = false; });
}

watch(() => [route.name, route.params.id, route.query.view], async () => {
    if (!isCreate.value && !record.value) {
        try {
            await fetchUser(route.params.id);
        } catch {
            router.replace({ name: 'not-found' });
            return;
        }
    }
    fill();
    ui.pageTitle = isCreate.value ? 'New User' : (viewOnly.value ? 'View User' : 'Edit User');
}, { immediate: true });

watch(form, () => { dirty.value = true; }, { deep: true });
watch([password, confirmPassword], () => { dirty.value = true; });

const rules = computed(() => passwordRules(password.value));
const meter = computed(() => rules.value.filter((rule) => rule[1]).length);
const meterColor = computed(() => meter.value <= 2 ? 'var(--color-danger)' : meter.value <= 4 ? 'var(--color-warning)' : 'var(--color-success)');
const activeRoles = computed(() => db.roles.filter((role) => role.status === 'Active'));
const heading = computed(() => isCreate.value ? 'New User' : (viewOnly.value ? record.value?.username : `Edit ${record.value?.username}`));

function fail(key, on) {
    if (on) errors[key] = true;
    else delete errors[key];
    return on;
}

async function submit() {
    const username = form.username.trim();
    const email = form.email.trim().toLowerCase();
    let bad = false;
    bad = fail('username', !/^[a-z0-9._]{3,50}$/.test(username)) || bad;
    bad = fail('first_name', !form.first_name.trim()) || bad;
    bad = fail('last_name', !form.last_name.trim()) || bad;
    bad = fail('email', !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) || bad;
    bad = fail('phone_number', !/^[0-9]{7,15}$/.test(form.phone_number.trim())) || bad;
    if (isCreate.value) bad = fail('confirm', password.value !== confirmPassword.value || !password.value || rules.value.some((rule) => !rule[1])) || bad;
    if (bad) {
        toast('Fix the highlighted fields.', 'error');
        await nextTick();
        document.querySelector('.invalid input, .invalid select')?.focus();
        return;
    }
    const [countryCode, countryIso] = form.country.split('|');
    const payload = {
        first_name: form.first_name.trim(),
        last_name: form.last_name.trim(),
        email,
        country_code: countryCode,
        country_iso: countryIso,
        phone_number: form.phone_number.trim(),
        role_code: form.role_code,
        status: form.status,
    };
    if (isCreate.value) {
        payload.username = username;
        payload.password = password.value;
        payload.password_confirmation = confirmPassword.value;
    }
    try {
        await saveUser(payload, record.value?.id);
    } catch (error) {
        flagErrors(errors, error);
        toast(firstError(error), 'error');
        await nextTick();
        document.querySelector('.invalid input, .invalid select')?.focus();
        return;
    }
    toast(record.value ? 'Changes saved' : 'User created');
    skipLeave.value = true;
    dirty.value = false;
    router.push('/users');
}

onBeforeRouteLeave((to) => {
    if (!dirty.value || skipLeave.value || viewOnly.value) return true;
    openModal({
        title: 'Discard unsaved changes?',
        body: 'Anything you have typed on this form is lost.',
        confirm: 'Discard',
        danger: true,
        onConfirm: () => {
            skipLeave.value = true;
            dirty.value = false;
            router.push(to.fullPath);
        },
    });
    return false;
});

function onLeave(event) {
    if (!dirty.value || viewOnly.value) return;
    event.preventDefault();
    event.returnValue = '';
}
onMounted(() => window.addEventListener('beforeunload', onLeave));
onUnmounted(() => window.removeEventListener('beforeunload', onLeave));
</script>

<template>
    <div class="page-head">
        <div>
            <h1>{{ heading }}</h1>
            <div class="sub">{{ isCreate ? 'The account starts as Pending until the email is verified.' : 'Username cannot be changed after creation.' }}</div>
        </div>
        <div class="spacer"></div>
        <RouterLink v-if="viewOnly && record && can('user.update')" class="btn btn-primary" :to="`/users/${record.id}`">Edit</RouterLink>
    </div>
    <form v-if="isCreate || record" class="card form-card" novalidate @submit.prevent="submit">
        <div class="form-section">
            <h3>Identity</h3>
            <div class="field" :class="{ invalid: errors.username }">
                <label for="username">Username <span class="req">*</span></label>
                <input id="username" v-model="form.username" class="input" :class="{ err: errors.username }" :readonly="!isCreate" :disabled="viewOnly">
                <div class="hint">3–50 characters, lowercase letters, digits, dot or underscore. Used to sign in, alongside the email.</div>
                <div class="error">Username is required and must be 3–50 valid characters.</div>
            </div>
            <div class="grid-2">
                <div class="field" :class="{ invalid: errors.first_name }">
                    <label for="first_name">First Name <span class="req">*</span></label>
                    <input id="first_name" v-model="form.first_name" class="input" :class="{ err: errors.first_name }" :disabled="viewOnly">
                    <div class="error">First name is required.</div>
                </div>
                <div class="field" :class="{ invalid: errors.last_name }">
                    <label for="last_name">Last Name <span class="req">*</span></label>
                    <input id="last_name" v-model="form.last_name" class="input" :class="{ err: errors.last_name }" :disabled="viewOnly">
                    <div class="error">Last name is required.</div>
                </div>
            </div>
        </div>
        <div class="form-section">
            <h3>Contact</h3>
            <div class="field" :class="{ invalid: errors.email }">
                <label for="email">Email <span class="req">*</span></label>
                <input id="email" v-model="form.email" class="input" :class="{ err: errors.email }" :disabled="viewOnly">
                <div class="hint">Changing this re-triggers verification.</div>
                <div class="error">Enter a valid, unique email address.</div>
            </div>
            <div class="field" :class="{ invalid: errors.phone_number }">
                <label for="phone_number">Phone Number <span class="req">*</span></label>
                <div class="phone-row">
                    <select id="country_code" v-model="form.country" class="select" :disabled="viewOnly">
                        <option v-for="country in COUNTRIES" :key="country[1]" :value="country[0] + '|' + country[1]">{{ flag(country[1]) }}  {{ country[2] }} ({{ country[0] }})</option>
                    </select>
                    <input id="phone_number" v-model="form.phone_number" class="input" :class="{ err: errors.phone_number }" placeholder="123456789" :disabled="viewOnly">
                </div>
                <div class="hint">7–15 digits, unique within the selected country code.</div>
                <div class="error">Enter 7–15 digits.</div>
            </div>
        </div>
        <div class="form-section">
            <h3>Access</h3>
            <div class="grid-2">
                <div class="field">
                    <label for="role_code">Role <span class="req">*</span></label>
                    <select id="role_code" v-model="form.role_code" class="select" :disabled="viewOnly">
                        <option v-for="role in activeRoles" :key="role.code" :value="role.code">{{ role.name }}</option>
                    </select>
                    <div class="hint">One role per user. The role decides every permission.</div>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" v-model="form.status" class="select" :disabled="viewOnly">
                        <option v-for="status in ['Active', 'Inactive', 'Pending', 'Suspended']" :key="status" :disabled="status === 'Pending' || status === 'Suspended'">{{ status }}</option>
                    </select>
                    <div class="hint">Pending and Suspended are set by the system.</div>
                </div>
            </div>
        </div>
        <div v-if="isCreate" class="form-section">
            <h3>Password</h3>
            <div class="grid-2">
                <div class="field">
                    <label for="pwd">Password <span class="req">*</span></label>
                    <input id="pwd" v-model="password" class="input" type="password">
                    <div class="pwd-meter"><i :style="{ width: (meter / rules.length * 100) + '%', background: meterColor }"></i></div>
                    <ul class="rule-list">
                        <li v-for="rule in rules" :key="rule[0]" :style="{ color: rule[1] ? 'var(--color-success)' : 'var(--text-muted)' }">{{ rule[1] ? '✓' : '○' }} {{ rule[0] }}</li>
                    </ul>
                </div>
                <div class="field" :class="{ invalid: errors.confirm }">
                    <label for="pwd2">Confirm Password <span class="req">*</span></label>
                    <input id="pwd2" v-model="confirmPassword" class="input" :class="{ err: errors.confirm }" type="password">
                    <div class="error">Passwords do not match the policy, or do not match each other.</div>
                </div>
            </div>
        </div>
        <div v-if="record" class="meta-foot">
            <div><div class="k">Created At</div>{{ fmtDate(record.created_at, true) }}</div>
            <div><div class="k">Updated At</div>{{ fmtDate(record.updated_at, true) }}</div>
            <div><div class="k">Deleted At</div>{{ record.deleted_at ? fmtDate(record.deleted_at, true) : '—' }}</div>
            <div><div class="k">Last Login</div>{{ record.last_login_at ? fmtRel(record.last_login_at) : 'Never' }}</div>
        </div>
        <div class="form-foot">
            <RouterLink class="btn" to="/users">{{ viewOnly ? 'Back' : 'Cancel' }}</RouterLink>
            <button v-if="!viewOnly" class="btn btn-primary" type="submit">{{ isCreate ? 'Create user' : 'Save changes' }}</button>
        </div>
    </form>
</template>
