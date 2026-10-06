<script setup>
import { computed } from 'vue';
import DataList from '../components/DataList.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { can, db, deleteUser, exportUsers, firstError, fmtDate, fmtRel, openModal, resetUserPassword, restoreUser, roleName, toast, updateUserStatus } from '../store';

const columns = [
    { key: 'username', label: 'Username', cls: 'name-cell' },
    { key: 'last_name', label: 'Full Name' },
    { key: 'email', label: 'Email' },
    { key: 'phone_number', label: 'Phone' },
    { key: 'role_code', label: 'Role' },
    { key: 'status', label: 'Status' },
    { key: 'created_at', label: 'Created At' },
    { key: 'act', label: '', sortable: false, align: 'right' },
];

const filters = computed(() => [
    { key: 'status', label: 'Status', options: ['Active', 'Inactive', 'Pending', 'Suspended'] },
    { key: 'role', label: 'Role', options: db.roles.map((role) => role.name), match: (row, value) => roleName(row.role_code) === value },
]);

function findUser(id) {
    return db.users.find((user) => user.id === id);
}

function remove(user) {
    openModal({
        title: `Delete user ${user.username}?`,
        danger: true,
        confirm: 'Delete',
        body: 'The account is soft-deleted: it leaves this list, the username and email stay reserved, and it can be restored later.',
        onConfirm: async () => {
            try {
                await deleteUser(user.id);
                toast('User deleted');
            } catch (error) {
                toast(firstError(error), 'error');
            }
        },
    });
}

async function restore(user) {
    try {
        await restoreUser(user.id);
        toast('User restored');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

async function toggle(user) {
    const status = user.status === 'Active' ? 'Inactive' : 'Active';
    try {
        await updateUserStatus(user.id, status);
        toast(`${user.username} is now ${status}`);
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

function resetPassword(user) {
    openModal({
        title: `Reset password for ${user.username}`,
        confirm: 'Send reset link',
        body: 'An email with a reset link, valid for 60 minutes, is sent and the account’s other sessions can sign in again only with the new password.',
        onConfirm: async () => {
            try {
                const body = await resetUserPassword(user.id);
                toast(body.message);
            } catch (error) {
                toast(firstError(error), 'error');
            }
        },
    });
}

async function exportRows() {
    try {
        await exportUsers();
        toast('Export downloaded');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}
</script>

<template>
    <div class="page-head">
        <div>
            <h1>User Management</h1>
            <div class="sub">People who can sign in, and the single role each one holds.</div>
        </div>
    </div>
    <DataList
        :rows="db.users"
        :columns="columns"
        :filters="filters"
        :search-fields="['username', 'first_name', 'last_name', 'email', 'phone_number']"
        search-placeholder="Search name, username, email, phone"
        soft-delete
        default-sort="created_at"
        default-dir="desc"
        empty-title="No users yet"
        empty-body="Create the first account to get started."
    >
        <template #toolbar>
            <button v-if="can('user.export')" class="btn" type="button" @click="exportRows">
                <Icon name="download" :size="15" />Export
            </button>
            <RouterLink v-if="can('user.create')" class="btn btn-primary" to="/users/new"><Icon name="plus" :size="15" />New User</RouterLink>
        </template>
        <template #empty>
            <RouterLink v-if="can('user.create')" class="btn btn-primary" to="/users/new">New User</RouterLink>
        </template>
        <template #cell="{ row, column }">
            <template v-if="column.key === 'username'">
                <div class="cell-strong">{{ row.username }}</div>
                <div v-if="row.deleted_at" class="cell-sub">deleted {{ fmtRel(row.deleted_at) }}</div>
            </template>
            <template v-else-if="column.key === 'last_name'">{{ row.first_name }} {{ row.last_name }}</template>
            <template v-else-if="column.key === 'email'">{{ row.email }}</template>
            <template v-else-if="column.key === 'phone_number'"><span class="mono">{{ row.country_code }} {{ row.phone_number }}</span></template>
            <template v-else-if="column.key === 'role_code'">{{ roleName(row.role_code) }}</template>
            <template v-else-if="column.key === 'status'"><StatusBadge :status="row.deleted_at ? 'Deleted' : row.status" /></template>
            <template v-else-if="column.key === 'created_at'">{{ fmtDate(row.created_at) }}</template>
            <div v-else class="row-actions">
                <template v-if="row.deleted_at">
                    <button v-if="can('user.restore')" class="btn btn-sm" type="button" @click="restore(findUser(row.id))"><Icon name="undo" :size="14" /> Restore</button>
                </template>
                <template v-else>
                    <RouterLink class="btn btn-sm btn-ghost" :to="`/users/${row.id}?view=1`" title="View"><Icon name="eye" :size="15" /></RouterLink>
                    <RouterLink v-if="can('user.update')" class="btn btn-sm btn-ghost" :to="`/users/${row.id}`" title="Edit"><Icon name="edit" :size="15" /></RouterLink>
                    <button v-if="can('user.reset_password')" class="btn btn-sm btn-ghost" type="button" title="Reset password" @click="resetPassword(findUser(row.id))"><Icon name="lock" :size="15" /></button>
                    <button v-if="can('user.update')" class="btn btn-sm btn-ghost" type="button" :title="row.status === 'Active' ? 'Deactivate' : 'Activate'" @click="toggle(findUser(row.id))"><Icon name="check" :size="15" /></button>
                    <button v-if="can('user.delete')" class="btn btn-sm btn-ghost danger-ghost" type="button" title="Delete" @click="remove(findUser(row.id))"><Icon name="trash" :size="15" /></button>
                </template>
            </div>
        </template>
    </DataList>
</template>
