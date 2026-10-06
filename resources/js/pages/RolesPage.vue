<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import DataList from '../components/DataList.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { can, db, deleteRole, duplicateRole, firstError, fmtDate, openModal, toast } from '../store';

const router = useRouter();

const columns = [
    { key: 'code', label: 'Code' },
    { key: 'name', label: 'Name' },
    { key: 'users', label: 'Users', align: 'right', sortValue: (row) => row.users_count || 0 },
    { key: 'perms', label: 'Permissions', align: 'right', sortValue: (row) => (row.permissions || []).length },
    { key: 'status', label: 'Status' },
    { key: 'created_at', label: 'Created At' },
    { key: 'updated_at', label: 'Updated At' },
    { key: 'act', label: '', sortable: false, align: 'right' },
];

const filters = [{ key: 'status', label: 'Status', options: ['Active', 'Inactive'] }];
const rows = computed(() => db.roles);

async function duplicate(role) {
    try {
        await duplicateRole(role.id);
        toast('Role duplicated');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

function remove(role) {
    const count = role.users_count || 0;
    if (count) {
        openModal({
            title: 'Cannot delete ' + role.code,
            confirm: 'Reassign users',
            cancel: 'Close',
            body: `${count} user${count === 1 ? ' holds' : 's hold'} this role. Reassign them to another role before deleting it.`,
            onConfirm: () => router.push('/users?role=' + encodeURIComponent(role.name)),
        });
        return;
    }
    openModal({
        title: 'Delete role ' + role.code + '?',
        danger: true,
        confirm: 'Delete',
        body: 'No user holds this role, so nothing loses access.',
        onConfirm: async () => {
            try {
                await deleteRole(role.id);
                toast('Role deleted');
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
            <h1>Role Management</h1>
            <div class="sub">A role is a named bundle of permission codes. Every user holds exactly one.</div>
        </div>
    </div>
    <DataList
        :rows="rows"
        :columns="columns"
        :filters="filters"
        :search-fields="['code', 'name', 'description']"
        search-placeholder="Search code or name"
        default-sort="code"
        default-dir="asc"
        empty-title="No roles yet"
        empty-body="Create a role to bundle permissions."
    >
        <template #toolbar>
            <RouterLink v-if="can('role.create')" class="btn btn-primary" to="/roles/new"><Icon name="plus" :size="15" />New Role</RouterLink>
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
            <RouterLink v-else-if="column.key === 'users'" :to="'/users?role=' + encodeURIComponent(row.name)">{{ row.users_count || 0 }}</RouterLink>
            <template v-else-if="column.key === 'perms'">{{ (row.permissions || []).length }} / {{ db.permissions.length }}</template>
            <StatusBadge v-else-if="column.key === 'status'" :status="row.status" />
            <template v-else-if="column.key === 'created_at'">{{ fmtDate(row.created_at) }}</template>
            <template v-else-if="column.key === 'updated_at'">{{ fmtDate(row.updated_at) }}</template>
            <div v-else class="row-actions">
                <RouterLink class="btn btn-sm btn-ghost" :to="`/roles/${row.id}?view=1`" title="View"><Icon name="eye" :size="15" /></RouterLink>
                <template v-if="row.code !== 'SUPER_ADMIN'">
                    <RouterLink v-if="can('role.update')" class="btn btn-sm btn-ghost" :to="`/roles/${row.id}`" title="Edit"><Icon name="edit" :size="15" /></RouterLink>
                    <button v-if="can('role.create')" class="btn btn-sm btn-ghost" type="button" title="Duplicate" @click="duplicate(row)"><Icon name="plus" :size="15" /></button>
                    <button v-if="can('role.delete') && !row.is_system" class="btn btn-sm btn-ghost danger-ghost" type="button" title="Delete" @click="remove(row)"><Icon name="trash" :size="15" /></button>
                </template>
            </div>
        </template>
    </DataList>
</template>
