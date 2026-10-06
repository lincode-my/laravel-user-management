<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    series: { type: Array, required: true },
    label: { type: String, default: 'Trend chart' },
});

const W = 720;
const H = 240;
const padL = 44;
const padR = 16;
const padT = 16;
const padB = 28;
const hover = ref(null);
const tipLeft = ref('12px');

const points = computed(() => props.series[0]?.points || []);
const max = computed(() => Math.max(...props.series.flatMap((series) => series.points.map((point) => point.y)), 0) * 1.12 || 1);

function X(index) {
    return padL + (index / Math.max(1, points.value.length - 1)) * (W - padL - padR);
}

function Y(value) {
    return H - padB - (value / max.value) * (H - padT - padB);
}

const gridLines = computed(() => Array.from({ length: 5 }, (_, index) => padT + index * (H - padT - padB) / 4));

function gridLabel(index) {
    return Math.round(max.value - index * max.value / 4);
}

const areaPath = computed(() => {
    const series = props.series[0];
    if (!series?.points.length) return '';
    const line = series.points.map((point, index) => (index ? 'L' : 'M') + X(index) + ' ' + Y(point.y)).join(' ');
    return `${line} L${X(series.points.length - 1)} ${H - padB} L${X(0)} ${H - padB} Z`;
});

const linePaths = computed(() => props.series.map((series) => ({
    name: series.name,
    color: series.color,
    d: series.points.map((point, index) => (index ? 'L' : 'M') + X(index) + ' ' + Y(point.y)).join(' '),
})));

const xLabels = computed(() => points.value.flatMap((point, index) => {
    const show = points.value.length <= 13 || index % Math.ceil(points.value.length / 8) === 0;
    return show ? [{ i: index, x: X(index), text: point.x }] : [];
}));

function onMove(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    const relative = (event.clientX - rect.left) / rect.width * W;
    const count = points.value.length;
    let index = Math.round((relative - padL) / ((W - padL - padR) / Math.max(1, count - 1)));
    index = Math.max(0, Math.min(count - 1, index));
    hover.value = index;
    tipLeft.value = Math.min(rect.width - 160, X(index) / W * rect.width + 12) + 'px';
}
</script>

<template>
    <div class="chart-mount">
        <svg :viewBox="`0 0 ${W} ${H}`" width="100%" role="img" :aria-label="label" @mousemove="onMove" @mouseleave="hover = null">
            <line v-for="(y, index) in gridLines" :key="'g' + index" :x1="padL" :x2="W - padR" :y1="y" :y2="y" stroke="var(--border)" stroke-width="1" />
            <text v-for="(y, index) in gridLines" :key="'t' + index" :x="padL - 8" :y="y + 4" text-anchor="end" font-size="10" fill="var(--text-muted)">{{ gridLabel(index) }}</text>
            <path v-if="areaPath" :d="areaPath" :fill="series[0].color" fill-opacity="0.1" stroke="none" />
            <path v-for="(seriesPath, index) in linePaths" :key="seriesPath.name" :d="seriesPath.d" fill="none" :stroke="seriesPath.color" :stroke-width="index ? 1.5 : 2.25" :stroke-dasharray="index ? '5 4' : undefined" stroke-linejoin="round" />
            <text v-for="item in xLabels" :key="item.i" :x="item.x" :y="H - 8" text-anchor="middle" font-size="10" fill="var(--text-muted)">{{ item.text }}</text>
            <line v-if="hover !== null" :x1="X(hover)" :x2="X(hover)" :y1="padT" :y2="H - padB" stroke="var(--color-primary)" stroke-width="1" stroke-dasharray="3 3" />
            <circle v-for="item in series" v-show="hover !== null" :key="item.name" :cx="hover === null ? 0 : X(hover)" :cy="hover === null ? 0 : Y(item.points[hover].y)" r="4" :fill="item.color" stroke="var(--surface)" stroke-width="2" />
        </svg>
        <div v-if="hover !== null" class="chart-tip" :style="{ left: tipLeft, top: '8px' }">
            <b>{{ points[hover].x }}</b>
            <div v-for="item in series" :key="item.name"><i :style="{ background: item.color }"></i>{{ item.name }}: <b>{{ item.points[hover].y }}</b></div>
        </div>
    </div>
</template>
