<script setup>
import DataList from '../components/DataList.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { can, db, deletePermission, detachPermission, firstError, fmtDate, openModal, savePermission, toast } from '../store';

const columns = [
    { key: 'code', label: 'Code' },
    { key: 'name', label: 'Name' },
    { key: 'resource', label: 'Resource' },
    { key: 'action', label: 'Action' },
    { key: 'roles', label: 'Roles', align: 'right', sortValue: (row) => row.roles_count || 0 },
    { key: 'status', label: 'Status' },
    { key: 'updated_at', label: 'Updated At' },
    { key: 'act', label: '', sortable: false, align: 'right' },
];

const resources = [...new Set(db.permissions.map((permission) => permission.resource))];
const filters = [
    { key: 'resource', label: 'Resource', options: resources },
    { key: 'status', label: 'Status', options: ['Active', 'Inactive'] },
];

function heldCodes(permission) {
    return db.roles.filter((role) => (role.permissions || []).includes(permission.code)).map((role) => role.code);
}

function toggle(permission) {
    const next = permission.status === 'Active' ? 'Inactive' : 'Active';
    openModal({
        title: next === 'Inactive' ? `Deactivate ${permission.code}?` : `Activate ${permission.code}?`,
        body: next === 'Inactive'
            ? 'It is denied everywhere immediately, even where it stays checked on a role. This is the safe way to retire a code.'
            : 'Roles that already hold this code regain it immediately.',
        confirm: next === 'Inactive' ? 'Deactivate' : 'Activate',
        danger: next === 'Inactive',
        onConfirm: async () => {
            try {
                await savePermission({
                    name: permission.name,
                    description: permission.description || '',
                    status: next,
                }, permission.id);
                toast(`${permission.code} is now ${next}`);
            } catch (error) {
                toast(firstError(error), 'error');
            }
        },
    });
}

function remove(permission) {
    const held = heldCodes(permission);
    if (held.length || permission.roles_count) {
        openModal({
            title: 'Cannot delete ' + permission.code,
            cancel: 'Close',
            confirm: 'Detach from roles',
            danger: true,
            body: (held.length ? held.join(', ') : 'Roles') + ' hold this permission. Detach them first, or deactivate the code instead.',
            onConfirm: async () => {
                try {
                    await detachPermission(permission.id);
                    toast('Detached from every role that held it');
                } catch (error) {
                    toast(firstError(error), 'error');
                }
            },
        });
        return;
    }
    openModal({
        title: 'Delete ' + permission.code + '?',
        danger: true,
        confirm: 'Delete',
        body: 'No role holds it. Any source that still checks this string will silently fail closed.',
        onConfirm: async () => {
            try {
                await deletePermission(permission.id);
                toast('Permission deleted');
            } catch (error) {
                toast(firstError(error), 'error');
            }
        },
    });
}
</script>

<template>
    <div class="page-head">
        <div>
            <h1>Permission Management</h1>
            <div class="sub">The code catalogue itself. Codes are what application source checks, so they are never renamed in place.</div>
        </div>
    </div>
    <div class="card card-pad callout"><b>Developer-facing.</b> Adding a code here does nothing until the application checks it. Retire a code by deactivating it, not by deleting it.</div>
    <DataList
        :rows="db.permissions"
        :columns="columns"
        :filters="filters"
        :search-fields="['code', 'name', 'description']"
        search-placeholder="Search code or name"
        default-sort="code"
        default-dir="asc"
        empty-title="No permissions yet"
        empty-body="The catalogue is empty."
    >
        <template #toolbar>
            <RouterLink v-if="can('permission.create')" class="btn btn-primary" to="/permissions/new"><Icon name="plus" :size="15" />New Permission</RouterLink>
        </template>
        <template #cell="{ row, column }">
            <template v-if="column.key === 'code'">
                <div class="mono cell-strong">{{ row.code }}</div>
                <span v-if="row.is_system" class="tag">System</span>
            </template>
            <template v-else-if="column.key === 'name'">
                <div class="cell-strong">{{ row.name }}</div>
                <div class="cell-sub">{{ row.description }}</div>
            </template>
            <template v-else-if="column.key === 'resource'">{{ row.resource }}</template>
            <span v-else-if="column.key === 'action'" class="mono">{{ row.action }}</span>
            <template v-else-if="column.key === 'roles'">{{ row.roles_count || 0 }}</template>
            <StatusBadge v-else-if="column.key === 'status'" :status="row.status" />
            <template v-else-if="column.key === 'updated_at'">{{ fmtDate(row.updated_at) }}</template>
            <div v-else class="row-actions">
                <RouterLink v-if="can('permission.update')" class="btn btn-sm btn-ghost" :to="`/permissions/${row.id}`" title="Edit"><Icon name="edit" :size="15" /></RouterLink>
                <button v-if="can('permission.update')" class="btn btn-sm btn-ghost" type="button" :title="row.status === 'Active' ? 'Deactivate' : 'Activate'" @click="toggle(row)"><Icon name="check" :size="15" /></button>
                <button v-if="can('permission.delete') && !row.is_system" class="btn btn-sm btn-ghost danger-ghost" type="button" title="Delete" @click="remove(row)"><Icon name="trash" :size="15" /></button>
            </div>
        </template>
    </DataList>
</template>
