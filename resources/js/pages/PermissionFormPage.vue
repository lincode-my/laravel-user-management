<script setup>
import { computed, reactive, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { db, logActivity, save, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();
const isCreate = computed(() => route.name === 'permission-create');
const record = computed(() => isCreate.value ? null : db.permissions.find((permission) => permission.id === route.params.id));
const form = reactive({ code: '', name: '', description: '', status: 'Active' });
const errors = reactive({});

watch(() => [route.name, route.params.id], () => {
    if (!isCreate.value && !record.value) {
        router.replace({ name: 'not-found' });
        return;
    }
    Object.assign(form, {
        code: record.value?.code || '',
        name: record.value?.name || '',
        description: record.value?.description || '',
        status: record.value?.status || 'Active',
    });
    ui.pageTitle = isCreate.value ? 'New Permission' : 'Edit Permission';
}, { immediate: true });

const validCode = computed(() => /^[a-z][a-z0-9_-]*\.[a-z][a-z0-9_]*$/.test(form.code.trim()));
const parts = computed(() => form.code.trim().split('.'));

function savePermission() {
    const code = form.code.trim();
    errors.code = !validCode.value || undefined;
    errors.name = !form.name.trim() || undefined;
    let bad = !validCode.value || !form.name.trim();
    if (isCreate.value && db.permissions.some((permission) => permission.code === code)) {
        errors.code = true;
        bad = true;
        toast('That code already exists.', 'error');
    }
    if (bad) return;
    const now = new Date().toISOString();
    const permission = record.value || { id: 'p' + Date.now(), is_system: false, created_at: now };
    Object.assign(permission, {
        code,
        resource: code.split('.')[0],
        action: code.split('.')[1],
        name: form.name.trim(),
        description: form.description.trim(),
        status: form.status,
        updated_at: now,
    });
    if (!record.value) {
        db.permissions.push(permission);
        const admin = db.roles.find((role) => role.code === 'SUPER_ADMIN');
        if (admin && !admin.permissions.includes(code)) admin.permissions.push(code);
        toast('Permission created and granted to SUPER_ADMIN');
    } else {
        toast('Permission saved');
    }
    save();
    logActivity(record.value ? 'permission.updated' : 'permission.created', `${record.value ? 'Updated permission ' : 'Created permission '}${code}`);
    router.push('/permissions');
}
</script>

<template>
    <div class="page-head">
        <div>
            <h1>{{ isCreate ? 'New Permission' : record?.code }}</h1>
            <div class="sub">Code is immutable after create. To rename, add the new code, assign it, ship the source change, then deactivate the old one.</div>
        </div>
    </div>
    <div v-if="isCreate || record" class="card form-card narrow">
        <div class="form-section">
            <div class="field" :class="{ invalid: errors.code }">
                <label for="code">Code <span class="req">*</span></label>
                <input id="code" v-model="form.code" class="input mono" :class="{ err: errors.code }" placeholder="report.export" :readonly="!isCreate">
                <div class="hint">Lowercase <span class="mono">resource.action</span>. Letters, digits and underscore, one dot.</div>
                <div class="error">Use the form resource.action, lowercase.</div>
            </div>
            <div v-if="validCode" class="derived">
                <span class="tag">resource: {{ parts[0] }}</span>
                <span class="tag">action: {{ parts[1] }}</span>
            </div>
            <div class="field" :class="{ invalid: errors.name }">
                <label for="name">Name <span class="req">*</span></label>
                <input id="name" v-model="form.name" class="input" :class="{ err: errors.name }" placeholder="Export reports">
                <div class="hint">The label shown in the role editor.</div>
                <div class="error">Name is required.</div>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" v-model="form.description" class="input" rows="2" placeholder="What this code actually gates"></textarea>
            </div>
            <div class="field field-narrow">
                <label for="status">Status</label>
                <select id="status" v-model="form.status" class="select">
                    <option>Active</option>
                    <option>Inactive</option>
                </select>
            </div>
            <div class="card card-pad" style="background:var(--surface-2)">
                <template v-if="validCode">In the role editor this appears under <b>{{ parts[0] }}</b> as <b>{{ form.name || '(no name yet)' }}</b>.</template>
                <template v-else>Enter a valid code to see where it lands in the role editor.</template>
            </div>
        </div>
        <div class="form-foot">
            <RouterLink class="btn" to="/permissions">Cancel</RouterLink>
            <button class="btn btn-primary" type="button" @click="savePermission">{{ isCreate ? 'Create permission' : 'Save changes' }}</button>
        </div>
    </div>
</template>
