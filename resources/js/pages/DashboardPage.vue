<script setup>
import { computed, ref } from 'vue';
import LineChart from '../components/LineChart.vue';
import RankList from '../components/RankList.vue';
import StackBar from '../components/StackBar.vue';
import { can, currentRole, currentUser, db, effectiveCodes, fmtRel } from '../store';

const range = ref(365);
const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const live = computed(() => db.users.filter((user) => !user.deleted_at));

function count(status) {
    return live.value.filter((user) => user.status === status).length;
}

const inactive = computed(() => count('Inactive') + count('Suspended'));
const addedThisMonth = computed(() => {
    const start = new Date();
    start.setDate(1);
    start.setHours(0, 0, 0, 0);
    return live.value.filter((user) => new Date(user.created_at) >= start).length;
});

const series = computed(() => {
    const steps = range.value === 30 ? 30 : 12;
    const points = [];
    for (let i = steps - 1; i >= 0; i--) {
        const date = new Date();
        if (range.value === 30) date.setDate(date.getDate() - i);
        else date.setMonth(date.getMonth() - i);
        const cut = date.getTime();
        const total = live.value.filter((user) => new Date(user.created_at) <= cut).length;
        const active = live.value.filter((user) => new Date(user.created_at) <= cut && user.status === 'Active').length;
        points.push({
            x: range.value === 30 ? `${date.getDate()}/${date.getMonth() + 1}` : months[date.getMonth()],
            total,
            active,
        });
    }
    return [
        { name: 'Total users', color: 'var(--color-primary)', points: points.map((point) => ({ x: point.x, y: point.total })) },
        { name: 'Active users', color: 'var(--color-success)', points: points.map((point) => ({ x: point.x, y: point.active })) },
    ];
});

const statusParts = computed(() => [
    { name: 'Active', value: count('Active'), color: 'var(--color-success)' },
    { name: 'Inactive', value: count('Inactive'), color: 'var(--color-secondary)' },
    { name: 'Pending', value: count('Pending'), color: 'var(--color-warning)' },
    { name: 'Suspended', value: count('Suspended'), color: 'var(--color-danger)' },
]);

const ranks = computed(() => db.roles.map((role) => ({
    name: role.name,
    value: role.users_count ?? live.value.filter((user) => user.role_code === role.code).length,
})));

const recent = computed(() => db.activity.slice(0, 5));
const activeShare = computed(() => live.value.length ? Math.round(count('Active') / live.value.length * 100) : 0);
</script>

<template>
    <div class="page-head">
        <div>
            <h1>Good to see you, {{ currentUser()?.first_name }}</h1>
            <div class="sub">Viewing the console as <b>{{ currentRole()?.name }}</b> · {{ effectiveCodes().length }}<template v-if="db.permissions.length"> of {{ db.permissions.length }}</template> permissions</div>
        </div>
    </div>
    <div class="stats">
        <div class="card stat"><div class="label">Total Users</div><div class="value">{{ live.length }}</div><div class="delta up">{{ addedThisMonth }} added this month</div></div>
        <div class="card stat"><div class="label">Active</div><div class="value">{{ count('Active') }}</div><div class="delta">{{ activeShare }}% of total</div></div>
        <div class="card stat"><div class="label">Inactive</div><div class="value">{{ inactive }}</div><div class="delta down">includes suspended</div></div>
        <div class="card stat"><div class="label">Pending</div><div class="value">{{ count('Pending') }}</div><div class="delta"><RouterLink to="/users?status=Pending">Review now</RouterLink></div></div>
    </div>
    <div class="chart-grid">
        <div class="card">
            <div class="card-head">
                User trend
                <div class="spacer"></div>
                <button class="btn btn-sm" :class="{ 'btn-primary': range === 30 }" type="button" @click="range = 30">30 days</button>
                <button class="btn btn-sm" :class="{ 'btn-primary': range !== 30 }" type="button" @click="range = 365">12 months</button>
            </div>
            <div class="card-pad">
                <LineChart :series="series" label="Total and active users over time" />
                <div class="legend" style="margin-top:10px">
                    <span><i style="background:var(--color-primary)"></i>Total users</span>
                    <span><i style="background:var(--color-success)"></i>Active users</span>
                </div>
            </div>
        </div>
        <div class="stack-gap">
            <div class="card">
                <div class="card-head">By status</div>
                <div class="card-pad"><StackBar :parts="statusParts" /></div>
            </div>
            <div class="card">
                <div class="card-head">By role</div>
                <div class="card-pad"><RankList :items="ranks" /></div>
            </div>
        </div>
    </div>
    <div v-if="can('activity-log.read')" class="card" style="margin-top:16px">
        <div class="card-head">Recent activity<div class="spacer"></div><RouterLink to="/activity" style="font-size:12px;font-weight:600">View all</RouterLink></div>
        <div class="card-pad">
            <ul class="timeline">
                <li v-for="item in recent" :key="item.id">
                    <span class="dot"></span>
                    <div><b>{{ item.actor }}</b> · {{ item.description }}</div>
                    <time>{{ fmtRel(item.created_at) }}</time>
                </li>
            </ul>
        </div>
    </div>
</template>
