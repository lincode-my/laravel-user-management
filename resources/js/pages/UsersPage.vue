<script setup>
import { computed } from 'vue';
import DataList from '../components/DataList.vue';
import Icon from '../components/Icon.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { can, db, fmtDate, fmtRel, logActivity, openModal, roleName, save, toast } from '../store';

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
        onConfirm: () => {
            user.deleted_at = new Date().toISOString();
            save();
            logActivity('user.deleted', 'Deleted user ' + user.username);
            toast('User deleted');
        },
    });
}

function restore(user) {
    user.deleted_at = null;
    save();
    logActivity('user.restored', 'Restored user ' + user.username);
    toast('User restored');
}

function toggle(user) {
    user.status = user.status === 'Active' ? 'Inactive' : 'Active';
    user.updated_at = new Date().toISOString();
    save();
    logActivity('user.updated', `Set ${user.username} to ${user.status}`);
    toast(`${user.username} is now ${user.status}`);
}

function resetPassword(user) {
    openModal({
        title: `Reset password for ${user.username}`,
        confirm: 'Send reset link',
        bodyHtml: '<p>Choose how the password is reset. Either way the account’s active sessions are revoked.</p><label class="radio-line"><input type="radio" name="rst" checked> <span>Email a reset link, valid 60 minutes</span></label><label class="radio-line"><input type="radio" name="rst"> <span>Set a temporary password, must change at next login</span></label>',
        onConfirm: () => {
            logActivity('user.password_reset', 'Reset password for ' + user.username);
            toast('Reset link sent to ' + user.email);
        },
    });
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
            <button v-if="can('user.export')" class="btn" type="button" @click="toast('Export queued — a later build writes a CSV of the filtered rows.', 'info')">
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
