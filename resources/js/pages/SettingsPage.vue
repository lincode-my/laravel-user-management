<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import StatusBadge from '../components/StatusBadge.vue';
import { DEFAULT_SETTINGS, PRESETS, THEME_TOKENS, TIMEZONES } from '../mock';
import { applyTheme, can, db, firstError, fmtDate, openModal, saveSettings, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}
const tabs = [
    { id: 'appearance', label: 'Appearance' },
    { id: 'localisation', label: 'Localisation' },
    { id: 'branding', label: 'Branding' },
    { id: 'security', label: 'Security', perm: 'setting.update_security' },
    { id: 'system', label: 'System' },
];
const savePerm = {
    appearance: 'setting.update_appearance',
    localisation: 'setting.update_localisation',
    branding: 'setting.update_branding',
    security: 'setting.update_security',
    system: 'setting.update_security',
};

function allowed(id) {
    const item = tabs.find((tab) => tab.id === id);
    return !!item && (!item.perm || can(item.perm));
}

const tab = ref(allowed(route.query.tab) ? route.query.tab : 'appearance');
const draft = reactive(clone(db.settings.theme));

watch(tab, (value) => {
    ui.pageTitle = 'Setting';
    if (route.query.tab !== value) router.replace({ query: { tab: value } });
    if (value === 'appearance') applyTheme(draft);
    else applyTheme();
}, { immediate: true });

watch(() => route.query.tab, (value) => {
    if (allowed(value) && value !== tab.value) tab.value = value;
});

function luminance(hex) {
    const value = parseInt(String(hex).replace('#', ''), 16);
    if (Number.isNaN(value)) return 0;
    const channel = (part) => {
        const scaled = part / 255;
        return scaled <= 0.03928 ? scaled / 12.92 : ((scaled + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * channel((value >> 16) & 255) + 0.7152 * channel((value >> 8) & 255) + 0.0722 * channel(value & 255);
}

const contrast = computed(() => {
    const left = luminance(draft.primary);
    const right = luminance(draft.primary_contrast);
    return ((Math.max(left, right) + 0.05) / (Math.min(left, right) + 0.05)).toFixed(2);
});

function preview() {
    draft.preset = draft.preset || 'Custom';
    applyTheme(draft);
}

function usePreset(name) {
    Object.assign(draft, PRESETS[name], { preset: name });
    applyTheme(draft);
}

function onHex(key, value) {
    if (!/^#[0-9a-fA-F]{6}$/.test(value)) {
        toast('Enter a 6-digit hex colour, e.g. #2563EB', 'error');
        return;
    }
    draft[key] = value;
    draft.preset = 'Custom';
    applyTheme(draft);
}

function saveTab() {
    const payload = tab.value === 'appearance' ? clone(draft) : sectionPayload(tab.value);
    persist(tab.value, payload, 'Settings saved');
}

function sectionPayload(id) {
    if (id === 'localisation') {
        return {
            timezone: db.settings.app.timezone,
            date_format: db.settings.app.date_format,
            time_format: db.settings.app.time_format,
            week_start: db.settings.app.week_start,
            locale: db.settings.app.locale,
            number_format: db.settings.app.number_format,
            currency: db.settings.app.currency,
        };
    }
    if (id === 'branding') {
        return {
            name: db.settings.app.name,
            short_name: db.settings.app.short_name,
            login_tagline: db.settings.app.login_tagline,
            footer: db.settings.app.footer,
            support_email: db.settings.app.support_email,
            url: db.settings.app.url,
            logo: db.settings.app.logo,
        };
    }
    if (id === 'security') return clone(db.settings.security);
    return {
        maintenance: db.settings.system.maintenance,
        maintenance_message: db.settings.system.maintenance_message,
        environment: db.settings.app.environment,
    };
}

function defaultsFor(id) {
    if (id === 'appearance') return clone(DEFAULT_SETTINGS.theme);
    if (id === 'localisation') {
        const app = DEFAULT_SETTINGS.app;
        return {
            timezone: app.timezone,
            date_format: app.date_format,
            time_format: app.time_format,
            week_start: app.week_start,
            locale: app.locale,
            number_format: app.number_format,
            currency: app.currency,
        };
    }
    if (id === 'branding') {
        const app = DEFAULT_SETTINGS.app;
        return {
            name: app.name,
            short_name: app.short_name,
            login_tagline: app.login_tagline,
            footer: app.footer,
            support_email: app.support_email,
            url: app.url,
            logo: app.logo,
        };
    }
    if (id === 'security') return clone(DEFAULT_SETTINGS.security);
    return {
        maintenance: DEFAULT_SETTINGS.system.maintenance,
        maintenance_message: DEFAULT_SETTINGS.system.maintenance_message,
        environment: DEFAULT_SETTINGS.app.environment,
    };
}

async function persist(section, payload, message) {
    try {
        await saveSettings(section, payload);
        if (section === 'appearance') Object.assign(draft, clone(db.settings.theme));
        applyTheme();
        toast(message);
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

function resetTab() {
    openModal({
        title: 'Reset this tab to defaults?',
        danger: true,
        confirm: 'Reset',
        body: 'Only the ' + tab.value + ' settings are reset. Nothing else changes.',
        onConfirm: () => {
            const payload = defaultsFor(tab.value);
            if (tab.value === 'appearance') {
                Object.assign(draft, payload);
                applyTheme(draft);
            }
            persist(tab.value, payload, 'Defaults restored for this tab');
        },
    });
}

function onLogo(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    if (file.size > 1024 * 1024) {
        toast('Logo must be under 1MB.', 'error');
        return;
    }
    const reader = new FileReader();
    reader.onload = () => { db.settings.app.logo = reader.result; };
    reader.readAsDataURL(file);
}

onBeforeUnmount(() => applyTheme());
</script>

<template>
    <div class="page-head">
        <div>
            <h1>Setting</h1>
            <div class="sub">Each tab saves on its own. Saved values apply to every user.</div>
        </div>
    </div>
    <div class="card">
        <div class="tabs">
            <button v-for="item in tabs" v-show="!item.perm || can(item.perm)" :key="item.id" type="button" :class="{ on: tab === item.id }" @click="tab = item.id">{{ item.label }}</button>
        </div>

        <template v-if="tab === 'appearance'">
            <div class="form-section">
                <h3>Presets</h3>
                <div class="presets">
                    <button v-for="(preset, name) in PRESETS" :key="name" class="preset" :class="{ on: draft.preset === name }" type="button" @click="usePreset(name)">
                        <span class="swatches">
                            <i :style="{ background: preset.primary }"></i>
                            <i :style="{ background: preset.accent }"></i>
                            <i :style="{ background: preset.sidebar_bg }"></i>
                            <i :style="{ background: preset.content_bg, border: '1px solid var(--border)' }"></i>
                        </span>
                        <span class="pname">{{ name }}</span>
                    </button>
                </div>
            </div>
            <div class="form-section">
                <h3>Colours</h3>
                <div v-for="token in THEME_TOKENS" :key="token[0]" class="token-row">
                    <span class="tname">{{ token[1] }}</span>
                    <span class="tuse">{{ token[2] }}</span>
                    <input type="color" :value="draft[token[0]]" @input="draft[token[0]] = $event.target.value; draft.preset = 'Custom'; preview()">
                    <input class="input mono" type="text" :value="draft[token[0]]" @change="onHex(token[0], $event.target.value)">
                </div>
                <div class="contrast-note" :class="{ warn: Number(contrast) < 4.5 }">
                    {{ Number(contrast) < 4.5 ? `⚠ Primary vs Primary contrast is ${contrast}:1, below WCAG AA 4.5:1.` : `✓ Primary vs Primary contrast is ${contrast}:1, passes WCAG AA.` }}
                </div>
            </div>
            <div class="form-section">
                <h3>Shape and mode</h3>
                <div class="grid-2">
                    <div class="field"><label>Default mode</label>
                        <select v-model="draft.mode" class="select" @change="preview"><option value="light">Light</option><option value="dark">Dark</option><option value="system">System</option></select>
                    </div>
                    <div class="field"><label>Border radius</label>
                        <select v-model="draft.radius" class="select" @change="applyTheme(draft)"><option value="square">Square</option><option value="rounded">Rounded</option><option value="pill">Pill</option></select>
                    </div>
                    <div class="field"><label>Density</label>
                        <select v-model="draft.density" class="select" @change="applyTheme(draft)"><option value="comfortable">Comfortable</option><option value="compact">Compact</option></select>
                    </div>
                    <div class="field"><label>Font</label>
                        <select v-model="draft.font" class="select" @change="applyTheme(draft)"><option>Inter</option><option>Roboto</option><option>Open Sans</option><option>Nunito</option><option>system-ui</option></select>
                    </div>
                </div>
                <label class="switch"><input v-model="draft.lock" type="checkbox" @change="applyTheme(draft)"><span>Lock theme to company default (hides the personal picker on My Profile)</span></label>
            </div>
            <div class="form-section">
                <h3>Live preview</h3>
                <div class="preview-pane">
                    <div class="card card-pad" style="max-width:520px">
                        <b>Sample card</b>
                        <p style="color:var(--text-muted);font-size:13px">Buttons, badges and a table row, drawn with the tokens above.</p>
                        <div class="preview-actions"><button class="btn btn-primary" type="button">Primary</button><button class="btn" type="button">Secondary</button><button class="btn btn-danger" type="button">Delete</button></div>
                        <div class="badge-row"><StatusBadge status="Active" /><StatusBadge status="Inactive" /><StatusBadge status="Pending" /><StatusBadge status="Suspended" /></div>
                    </div>
                </div>
            </div>
        </template>

        <div v-else-if="tab === 'localisation'" class="form-section">
            <div class="grid-2">
                <div class="field"><label>Timezone</label><select v-model="db.settings.app.timezone" class="select"><option v-for="zone in TIMEZONES" :key="zone">{{ zone }}</option></select><div class="hint">All timestamps render in this zone. Storage stays UTC.</div></div>
                <div class="field"><label>Date format</label><select v-model="db.settings.app.date_format" class="select"><option>DD/MM/YYYY</option><option>MM/DD/YYYY</option><option>YYYY-MM-DD</option><option>D MMM YYYY</option></select></div>
                <div class="field"><label>Time format</label><select v-model="db.settings.app.time_format" class="select"><option value="24">24</option><option value="12">12</option></select><div class="hint">24-hour or 12-hour clock.</div></div>
                <div class="field"><label>First day of week</label><select v-model="db.settings.app.week_start" class="select"><option>Monday</option><option>Sunday</option></select></div>
                <div class="field"><label>Default language</label><select v-model="db.settings.app.locale" class="select"><option value="en">en</option></select><div class="hint">English ships; the token set is in place for more.</div></div>
                <div class="field"><label>Number format</label><select v-model="db.settings.app.number_format" class="select"><option>1,234.56</option><option>1.234,56</option><option>1 234.56</option></select></div>
                <div class="field"><label>Currency</label><select v-model="db.settings.app.currency" class="select"><option>MYR</option><option>SGD</option><option>IDR</option><option>THB</option><option>USD</option><option>EUR</option><option>GBP</option></select></div>
            </div>
            <div class="hint">Sample: {{ fmtDate(new Date().toISOString(), true) }}</div>
        </div>

        <div v-else-if="tab === 'branding'" class="form-section">
            <div class="grid-2">
                <div class="field"><label>Application name</label><input v-model="db.settings.app.name" class="input"><div class="hint">Login heading, menu header, tab title, email sender name.</div></div>
                <div class="field"><label>Short name</label><input v-model="db.settings.app.short_name" class="input"><div class="hint">Shown when the side menu is collapsed.</div></div>
                <div class="field"><label>Login tagline</label><input v-model="db.settings.app.login_tagline" class="input"></div>
                <div class="field"><label>Footer text</label><input v-model="db.settings.app.footer" class="input"></div>
                <div class="field"><label>Support contact</label><input v-model="db.settings.app.support_email" class="input"><div class="hint">Shown on error and lockout screens.</div></div>
                <div class="field"><label>Application URL</label><input v-model="db.settings.app.url" class="input"></div>
            </div>
            <div class="field">
                <label>Logo</label>
                <input class="input file-input" type="file" accept="image/*" @change="onLogo">
                <div class="hint">PNG, SVG, JPEG, or WebP, max 1MB. Saved for every user.</div>
                <img v-if="db.settings.app.logo" class="logo-preview" :src="db.settings.app.logo" alt="Logo preview">
            </div>
        </div>

        <template v-else-if="tab === 'security'">
            <div class="form-section">
                <h3>Password policy</h3>
                <div class="grid-2">
                    <div class="field"><label>Minimum length</label><input v-model.number="db.settings.security.pwd_min" class="input" type="number" min="6" max="64"></div>
                    <div class="field"><label>Reuse history depth</label><input v-model.number="db.settings.security.pwd_history" class="input" type="number" min="0" max="24"></div>
                    <div class="field"><label>Expiry (days, 0 = never)</label><input v-model.number="db.settings.security.pwd_expiry_days" class="input" type="number" min="0"></div>
                </div>
                <label class="switch"><input v-model="db.settings.security.pwd_upper" type="checkbox"><span>Require an uppercase letter</span></label><br>
                <label class="switch"><input v-model="db.settings.security.pwd_lower" type="checkbox"><span>Require a lowercase letter</span></label><br>
                <label class="switch"><input v-model="db.settings.security.pwd_digit" type="checkbox"><span>Require a digit</span></label><br>
                <label class="switch"><input v-model="db.settings.security.pwd_symbol" type="checkbox"><span>Require a symbol</span></label>
            </div>
            <div class="form-section">
                <h3>Sessions and lockout</h3>
                <div class="grid-2">
                    <div class="field"><label>Failed attempts before lockout</label><input v-model.number="db.settings.security.lockout_attempts" class="input" type="number" min="1"></div>
                    <div class="field"><label>Lockout duration (minutes)</label><input v-model.number="db.settings.security.lockout_minutes" class="input" type="number" min="1"></div>
                    <div class="field"><label>Session timeout (minutes)</label><input v-model.number="db.settings.security.session_timeout" class="input" type="number" min="5"></div>
                    <div class="field"><label>Two-factor authentication</label><select v-model="db.settings.security.two_factor" class="select"><option value="off">off</option><option value="optional">optional</option><option value="required">required</option></select></div>
                </div>
                <label class="switch"><input v-model="db.settings.security.concurrent_sessions" type="checkbox"><span>Allow concurrent sessions</span></label><br>
                <label class="switch"><input v-model="db.settings.security.force_change_first_login" type="checkbox"><span>Force a password change at first login</span></label>
                <div class="field"><label>IP allowlist</label><textarea v-model="db.settings.security.ip_allowlist" class="input" rows="2" placeholder="203.0.113.0/24"></textarea><div class="hint">Blank allows every address.</div></div>
            </div>
        </template>

        <div v-else-if="tab === 'system'" class="form-section">
            <label class="switch"><input v-model="db.settings.system.maintenance" type="checkbox"><span>Maintenance mode (SUPER_ADMIN bypasses it)</span></label>
            <div class="field"><label>Maintenance message</label><input v-model="db.settings.system.maintenance_message" class="input"></div>
            <div class="grid-2">
                <div class="field"><label>Environment label</label><select v-model="db.settings.app.environment" class="select"><option>Production</option><option>Staging</option><option>UAT</option></select></div>
                <div class="field"><label>Version</label><input class="input" :value="db.settings.app.version" readonly><div class="hint">Read-only, set at build time.</div></div>
            </div>
        </div>

        <div v-if="can(savePerm[tab])" class="form-foot">
            <button class="btn" type="button" @click="resetTab">Reset to defaults</button>
            <button class="btn btn-primary" type="button" @click="saveTab">Save changes</button>
        </div>
    </div>
</template>
