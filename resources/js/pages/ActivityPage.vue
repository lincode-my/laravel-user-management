<script setup>
import { computed } from 'vue';
import DataList from '../components/DataList.vue';
import { db, fmtDate, fmtRel } from '../store';

const columns = [
    { key: 'created_at', label: 'When' },
    { key: 'actor', label: 'Actor' },
    { key: 'action', label: 'Action' },
    { key: 'description', label: 'Description' },
];

const filters = computed(() => [{
    key: 'action',
    label: 'Action',
    options: [...new Set(db.activity.map((item) => item.action))].sort(),
}]);
</script>

<template>
    <div class="page-head">
        <div>
            <h1>Activity Log</h1>
            <div class="sub">One row per notable action, written by the application. Read-only, never edited.</div>
        </div>
    </div>
    <DataList
        :rows="db.activity"
        :columns="columns"
        :filters="filters"
        :search-fields="['actor', 'action', 'description']"
        search-placeholder="Search actor, action or description"
        default-sort="created_at"
        default-dir="desc"
        empty-title="No activity yet"
        empty-body="Actions taken in this preview will show up here."
    >
        <template #cell="{ row, column }">
            <template v-if="column.key === 'created_at'">
                <div>{{ fmtDate(row.created_at, true) }}</div>
                <div class="cell-sub">{{ fmtRel(row.created_at) }}</div>
            </template>
            <span v-else-if="column.key === 'actor'" class="cell-strong">{{ row.actor }}</span>
            <span v-else-if="column.key === 'action'" class="mono">{{ row.action }}</span>
            <template v-else>{{ row.description }}</template>
        </template>
    </DataList>
</template>
