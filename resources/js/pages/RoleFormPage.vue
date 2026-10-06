<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router';
import { can, db, fmtDate, logActivity, openModal, permissionGroups, save, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();
const isCreate = computed(() => route.name === 'role-create');
const viewOnly = computed(() => route.query.view === '1');
const record = computed(() => isCreate.value ? null : db.roles.find((role) => role.id === route.params.id));
const locked = computed(() => viewOnly.value || record.value?.code === 'SUPER_ADMIN');
const canAssign = computed(() => can('role.assign_permission') && !locked.value);
const tab = ref('details');
const skipLeave = ref(false);
const dirty = ref(false);
const errors = reactive({});
const picked = reactive({});
const form = reactive({ code: '', name: '', description: '', status: 'Active' });
const groups = computed(() => permissionGroups());
const pickedCount = computed(() => Object.keys(picked).length);
const userCount = computed(() => db.users.filter((user) => !user.deleted_at && user.role_code === record.value?.code).length);

function fill() {
    const role = record.value;
    Object.assign(form, {
        code: role?.code || '',
        name: role?.name || '',
        description: role?.description || '',
        status: role?.status || 'Active',
    });
    for (const key of Object.keys(picked)) delete picked[key];
    for (const code of role?.permissions || []) picked[code] = true;
    dirty.value = false;
    tab.value = 'details';
    Object.keys(errors).forEach((key) => delete errors[key]);
    queueMicrotask(() => { dirty.value = false; });
}

watch(() => [route.name, route.params.id, route.query.view], () => {
    if (!isCreate.value && !record.value) {
        router.replace({ name: 'not-found' });
        return;
    }
    fill();
    ui.pageTitle = isCreate.value ? 'New Role' : (viewOnly.value ? 'View Role' : 'Edit Role');
}, { immediate: true });

watch(form, () => { dirty.value = true; }, { deep: true });

function groupOn(resource) {
    return (groups.value[resource] || []).filter((permission) => picked[permission.code]).length;
}

function setIndeterminate(element, resource) {
    if (!element) return;
    const on = groupOn(resource);
    const total = groups.value[resource].length;
    element.indeterminate = on > 0 && on < total;
}

function toggleGroup(resource, checked) {
    dirty.value = true;
    for (const permission of groups.value[resource] || []) {
        if (permission.status !== 'Active') continue;
        if (checked) picked[permission.code] = true;
        else delete picked[permission.code];
    }
}

function togglePerm(permission, checked) {
    dirty.value = true;
    const code = permission.code;
    const resource = permission.resource;
    if (checked) {
        picked[code] = true;
        const read = resource + '.read';
        if (code !== read && db.permissions.some((item) => item.code === read) && !picked[read]) {
            picked[read] = true;
            toast('Also granted ' + read + ' — a write permission needs its read.', 'info');
        }
        return;
    }
    delete picked[code];
    if (!code.endsWith('.read')) return;
    const writes = (groups.value[resource] || []).filter((item) => item.code !== code && picked[item.code]).map((item) => item.code);
    if (!writes.length) return;
    openModal({
        title: `Also clear the ${writes.length} write permission${writes.length === 1 ? '' : 's'} for ${resource}?`,
        body: 'Holding a write permission without its read is treated as no access.',
        confirm: 'Clear them',
        cancel: 'Keep them',
        onConfirm: () => writes.forEach((codeName) => delete picked[codeName]),
    });
}

function selectAll() {
    dirty.value = true;
    db.permissions.filter((permission) => permission.status === 'Active').forEach((permission) => { picked[permission.code] = true; });
}

function clearAll() {
    dirty.value = true;
    Object.keys(picked).forEach((code) => delete picked[code]);
}

function saveRole() {
    let bad = !/^[A-Z][A-Z0-9_]{2,49}$/.test(form.code.trim());
    errors.code = bad || undefined;
    errors.name = !form.name.trim() || undefined;
    if (!isCreate.value) errors.code = undefined;
    if (!form.name.trim()) bad = true;
    if (isCreate.value && db.roles.some((role) => role.code === form.code.trim())) {
        errors.code = true;
        bad = true;
        toast('That code is already in use.', 'error');
    }
    if (!/^[A-Z][A-Z0-9_]{2,49}$/.test(form.code.trim())) {
        errors.code = true;
        bad = true;
    }
    if (bad) return;
    const now = new Date().toISOString();
    const role = record.value || { id: 'r' + Date.now(), is_system: false, created_at: now, deleted_at: null, permissions: [] };
    Object.assign(role, {
        code: form.code.trim(),
        name: form.name.trim(),
        description: form.description.trim(),
        status: form.status,
        permissions: Object.keys(picked),
        updated_at: now,
    });
    if (!record.value) db.roles.push(role);
    save();
    logActivity(record.value ? 'role.updated' : 'role.created', `${record.value ? 'Updated role ' : 'Created role '}${role.code} (${pickedCount.value} permissions)`);
    toast(record.value ? 'Role saved — takes effect on the next request' : 'Role created');
    skipLeave.value = true;
    dirty.value = false;
    router.push('/roles');
}

onBeforeRouteLeave((to) => {
    if (!dirty.value || skipLeave.value || locked.value) return true;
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
</script>

<template>
    <div class="page-head">
        <div>
            <h1>{{ isCreate ? 'New Role' : record?.name }}</h1>
            <div class="sub">{{ record?.code === 'SUPER_ADMIN' ? 'Super Administrator is read-only and always holds every permission.' : 'The code is what application source checks, so it cannot change after create.' }}</div>
        </div>
        <div class="spacer"></div>
        <RouterLink v-if="viewOnly && record && record.code !== 'SUPER_ADMIN' && can('role.update')" class="btn btn-primary" :to="`/roles/${record.id}`">Edit</RouterLink>
    </div>
    <div v-if="isCreate || record" class="card form-card mid">
        <div class="tabs">
            <button type="button" :class="{ on: tab === 'details' }" @click="tab = 'details'">Details</button>
            <button type="button" :class="{ on: tab === 'perms' }" @click="tab = 'perms'">Permissions <span class="tag">{{ pickedCount }}</span></button>
        </div>
        <div v-show="tab === 'details'">
            <div class="form-section">
                <div class="grid-2">
                    <div class="field" :class="{ invalid: errors.code }">
                        <label for="code">Code <span class="req">*</span></label>
                        <input id="code" v-model="form.code" class="input mono" :class="{ err: errors.code }" :readonly="!isCreate" :disabled="locked">
                        <div class="hint">UPPER_SNAKE, 3–50 characters, unique.</div>
                        <div class="error">Use UPPER_SNAKE, 3–50 characters.</div>
                    </div>
                    <div class="field" :class="{ invalid: errors.name }">
                        <label for="name">Name <span class="req">*</span></label>
                        <input id="name" v-model="form.name" class="input" :class="{ err: errors.name }" :disabled="locked">
                        <div class="error">Name is required.</div>
                    </div>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" v-model="form.description" class="input" rows="2" :disabled="locked"></textarea>
                </div>
                <div class="field field-narrow">
                    <label for="status">Status</label>
                    <select id="status" v-model="form.status" class="select" :disabled="locked">
                        <option>Active</option>
                        <option>Inactive</option>
                    </select>
                    <div class="hint">Inactive hides the role from the user form and denies its users.</div>
                </div>
            </div>
            <div v-if="record" class="meta-foot">
                <div><div class="k">Created At</div>{{ fmtDate(record.created_at, true) }}</div>
                <div><div class="k">Updated At</div>{{ fmtDate(record.updated_at, true) }}</div>
                <div><div class="k">Users</div>{{ userCount }}</div>
                <div><div class="k">System role</div>{{ record.is_system ? 'Yes' : 'No' }}</div>
            </div>
        </div>
        <div v-show="tab === 'perms'">
            <div class="toolbar">
                <b>{{ pickedCount }} of {{ db.permissions.length }} selected</b>
                <div class="spacer"></div>
                <template v-if="canAssign">
                    <button class="btn btn-sm" type="button" @click="selectAll">Select all</button>
                    <button class="btn btn-sm" type="button" @click="clearAll">Clear all</button>
                </template>
            </div>
            <div class="card-pad">
                <div v-for="(list, resource) in groups" :key="resource" class="perm-group">
                    <div class="perm-group-head">
                        <input
                            :key="resource + groupOn(resource)"
                            type="checkbox"
                            class="cb"
                            :checked="groupOn(resource) === list.length && list.length > 0"
                            :disabled="!canAssign"
                            :ref="(el) => setIndeterminate(el, resource)"
                            @change="toggleGroup(resource, $event.target.checked)"
                        >
                        <span class="name">{{ String(resource).replace('-', ' ') }}</span>
                        <span class="count">{{ groupOn(resource) }} of {{ list.length }}</span>
                    </div>
                    <div class="perm-list">
                        <label v-for="permission in list" :key="permission.code" class="perm-row" :class="{ off: permission.status !== 'Active' }">
                            <input type="checkbox" class="cb" :checked="!!picked[permission.code]" :disabled="!canAssign || permission.status !== 'Active'" @change="togglePerm(permission, $event.target.checked)">
                            <span class="meta">
                                <b>{{ permission.name }} <span v-if="permission.status !== 'Active'" class="tag">Inactive</span></b>
                                <span class="mono code">{{ permission.code }}</span>
                                <p>{{ permission.description }}</p>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-foot">
            <RouterLink class="btn" to="/roles">{{ locked ? 'Back' : 'Cancel' }}</RouterLink>
            <button v-if="!locked" class="btn btn-primary" type="button" @click="saveRole">{{ isCreate ? 'Create role' : 'Save changes' }}</button>
        </div>
    </div>
</template>
