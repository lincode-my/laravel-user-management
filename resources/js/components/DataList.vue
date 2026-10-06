<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Icon from './Icon.vue';
import { db } from '../store';

const props = defineProps({
    rows: { type: Array, required: true },
    columns: { type: Array, required: true },
    filters: { type: Array, default: () => [] },
    searchFields: { type: Array, default: () => [] },
    searchPlaceholder: { type: String, default: 'Search' },
    softDelete: Boolean,
    defaultSort: { type: String, default: '' },
    defaultDir: { type: String, default: 'desc' },
    emptyTitle: { type: String, default: 'Nothing here yet' },
    emptyBody: { type: String, default: '' },
});

const route = useRoute();
const router = useRouter();

const q = ref(route.query.q || '');
const searchInput = ref(q.value);
const sort = ref(route.query.sort || props.defaultSort);
const dir = ref(route.query.dir || props.defaultDir);
const page = ref(parseInt(route.query.page || '1', 10) || 1);
const size = ref(parseInt(route.query.size || String(db.settings.data.page_size), 10) || 25);
const deleted = ref(route.query.deleted === '1');
const filterState = ref(Object.fromEntries(props.filters.map((filter) => [filter.key, route.query[filter.key] || ''])));

let searchTimer;
watch(searchInput, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        q.value = value;
        page.value = 1;
    }, 300);
});

const filtered = computed(() => {
    let list = props.rows.slice();
    if (props.softDelete && !deleted.value) list = list.filter((row) => !row.deleted_at);
    const needle = q.value.trim().toLowerCase();
    if (needle) {
        list = list.filter((row) => props.searchFields.some((field) => String(row[field] || '').toLowerCase().includes(needle)));
    }
    for (const filter of props.filters) {
        const value = filterState.value[filter.key];
        if (!value) continue;
        list = list.filter((row) => filter.match ? filter.match(row, value) : String(row[filter.key]) === value);
    }
    if (sort.value) {
        const column = props.columns.find((item) => item.key === sort.value);
        list.sort((a, b) => {
            const left = column?.sortValue ? column.sortValue(a) : a[sort.value];
            const right = column?.sortValue ? column.sortValue(b) : b[sort.value];
            if (left === right) return 0;
            return (left > right ? 1 : -1) * (dir.value === 'asc' ? 1 : -1);
        });
    }
    return list;
});

const pageCount = computed(() => Math.max(1, Math.ceil(filtered.value.length / size.value)));
const currentPage = computed(() => Math.min(page.value, pageCount.value));
const slice = computed(() => filtered.value.slice((currentPage.value - 1) * size.value, currentPage.value * size.value));

const pageButtons = computed(() => {
    const total = pageCount.value;
    const current = currentPage.value;
    const buttons = [];
    for (let number = 1; number <= total; number++) {
        if (total <= 7 || number === 1 || number === total || Math.abs(number - current) <= 1) buttons.push(number);
    }
    return buttons;
});

const chips = computed(() => {
    const items = props.filters
        .filter((filter) => filterState.value[filter.key])
        .map((filter) => ({ key: filter.key, label: `${filter.label}: ${filterState.value[filter.key]}` }));
    if (q.value) items.push({ key: 'q', label: `Search: ${q.value}` });
    return items;
});

const filtering = computed(() => chips.value.length > 0);

watch(filtered, () => {
    if (page.value > pageCount.value) page.value = pageCount.value;
});

watch([q, sort, dir, page, size, deleted, filterState], () => {
    const query = {};
    if (q.value) query.q = q.value;
    if (sort.value) {
        query.sort = sort.value;
        query.dir = dir.value;
    }
    if (page.value > 1) query.page = String(page.value);
    if (size.value !== db.settings.data.page_size) query.size = String(size.value);
    for (const filter of props.filters) {
        if (filterState.value[filter.key]) query[filter.key] = filterState.value[filter.key];
    }
    if (deleted.value) query.deleted = '1';
    router.replace({ query });
}, { deep: true });

function onSort(column) {
    if (column.sortable === false) return;
    if (sort.value === column.key) dir.value = dir.value === 'asc' ? 'desc' : 'asc';
    else {
        sort.value = column.key;
        dir.value = 'asc';
    }
}

function clear(key) {
    if (key === 'all') {
        q.value = '';
        searchInput.value = '';
        for (const filter of props.filters) filterState.value[filter.key] = '';
    } else if (key === 'q') {
        q.value = '';
        searchInput.value = '';
    } else {
        filterState.value[key] = '';
    }
    page.value = 1;
}

function go(number) {
    page.value = number;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <div class="card">
        <div class="toolbar">
            <div class="search">
                <Icon name="search" :size="16" />
                <input v-model="searchInput" class="input" :placeholder="searchPlaceholder">
            </div>
            <select v-for="filter in filters" :key="filter.key" v-model="filterState[filter.key]" class="select auto" @change="page = 1">
                <option value="">{{ filter.label }}: All</option>
                <option v-for="option in filter.options" :key="option" :value="option">{{ option }}</option>
            </select>
            <label v-if="softDelete" class="switch">
                <input v-model="deleted" type="checkbox" @change="page = 1">
                <span>Show deleted</span>
            </label>
            <div class="spacer"></div>
            <slot name="toolbar" />
        </div>
        <div v-if="chips.length" class="chips">
            <span v-for="chip in chips" :key="chip.key" class="chip">
                {{ chip.label }}
                <button type="button" :aria-label="'Remove ' + chip.label" @click="clear(chip.key)">&times;</button>
            </span>
            <button class="btn btn-sm btn-ghost" type="button" @click="clear('all')">Clear all</button>
        </div>
        <div v-if="slice.length" class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            :class="{ sortable: column.sortable !== false, 'align-right': column.align === 'right' }"
                            @click="onSort(column)"
                        >
                            {{ column.label }}<template v-if="sort === column.key">{{ dir === 'asc' ? ' ↑' : ' ↓' }}</template>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in slice" :key="row.id" :class="{ deleted: row.deleted_at }">
                        <td v-for="column in columns" :key="column.key" :class="[column.cls, { 'align-right': column.align === 'right' }]">
                            <slot name="cell" :row="row" :column="column">{{ row[column.key] }}</slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="empty">
            <template v-if="filtering">
                <h3>No results</h3>
                <p>Nothing matches the current search and filters.</p>
                <button class="btn" type="button" @click="clear('all')">Clear filters</button>
            </template>
            <template v-else>
                <h3>{{ emptyTitle }}</h3>
                <p>{{ emptyBody }}</p>
                <slot name="empty" />
            </template>
        </div>
        <div class="pager">
            <span>{{ filtered.length }} record{{ filtered.length === 1 ? '' : 's' }}</span>
            <select v-model.number="size" class="select" @change="page = 1">
                <option v-for="option in [10, 25, 50, 100]" :key="option" :value="option">{{ option }}</option>
            </select>
            <span>per page</span>
            <div class="spacer"></div>
            <div class="pager-nav">
                <button type="button" :disabled="currentPage === 1" @click="go(currentPage - 1)">Prev</button>
                <template v-for="(number, index) in pageButtons" :key="number">
                    <span v-if="index > 0 && number - pageButtons[index - 1] > 1">…</span>
                    <button type="button" :class="{ on: number === currentPage }" @click="go(number)">{{ number }}</button>
                </template>
                <button type="button" :disabled="currentPage === pageCount" @click="go(currentPage + 1)">Next</button>
            </div>
        </div>
    </div>
</template>
