import { reactive } from 'vue';
import { buildDb, PRESETS } from './mock';

const KEY = 'admintpl.db.v1';
const TOKEN_KEYS = ['primary', 'primary_contrast', 'secondary', 'accent', 'success', 'warning', 'danger', 'sidebar_bg', 'content_bg'];

function loadDb() {
    try {
        const raw = localStorage.getItem(KEY);
        if (raw) return JSON.parse(raw);
    } catch {
        /* private mode */
    }
    return buildDb();
}

export const db = reactive(loadDb());

export const ui = reactive({
    toasts: [],
    modal: null,
    collapsed: localStorage.getItem('admintpl.collapsed') === '1',
    drawer: false,
    dropdown: null,
    pageTitle: '',
});

export function save() {
    try {
        localStorage.setItem(KEY, JSON.stringify(db));
    } catch {
        /* quota */
    }
}

export function resetDemo() {
    const fresh = buildDb();
    for (const key of Object.keys(db)) delete db[key];
    Object.assign(db, fresh);
    save();
    applyTheme();
}

export function currentUser() {
    return db.users.find((user) => user.id === db.session.user_id) || db.users[0];
}

export function currentRole() {
    return db.roles.find((role) => role.code === db.session.view_as) || null;
}

export function effectiveCodes() {
    const role = currentRole();
    if (!role || role.status !== 'Active') return [];
    const live = new Set(db.permissions.filter((permission) => permission.status === 'Active').map((permission) => permission.code));
    return role.permissions.filter((code) => live.has(code));
}

export function can(code) {
    return effectiveCodes().includes(code);
}

export function canAny(codes) {
    return codes.some((code) => can(code));
}

export function roleName(code) {
    return db.roles.find((role) => role.code === code)?.name || code;
}

export function effectiveTheme() {
    const theme = db.settings.theme;
    const me = currentUser();
    if (!theme.lock && me?.theme_preset && PRESETS[me.theme_preset]) {
        return { ...theme, ...PRESETS[me.theme_preset], preset: me.theme_preset };
    }
    return theme;
}

export function applyTheme(override) {
    const theme = override || effectiveTheme();
    const root = document.documentElement;
    const mode = theme.mode === 'system'
        ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
        : (theme.mode || 'light');
    for (const key of TOKEN_KEYS) {
        const cssKey = '--color-' + key.replaceAll('_', '-');
        // Dark mode supplies its own page and sidebar surfaces in CSS.
        // Inline light values would otherwise win over that palette.
        if (mode === 'dark' && (key === 'sidebar_bg' || key === 'content_bg')) {
            root.style.removeProperty(cssKey);
            continue;
        }
        if (theme[key]) root.style.setProperty(cssKey, theme[key]);
    }
    root.setAttribute('data-radius', theme.radius || 'rounded');
    root.setAttribute('data-density', theme.density || 'comfortable');
    root.setAttribute('data-theme', mode);
    const font = theme.font || 'Inter';
    root.style.setProperty('--font-family', `${font}, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`);
}

export function resolvedMode(theme = effectiveTheme()) {
    if (theme.mode === 'system') {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    return theme.mode || 'light';
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

export function fmtDate(iso, withTime = false) {
    if (!iso) return '—';
    const date = new Date(iso);
    const dd = String(date.getDate()).padStart(2, '0');
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const yyyy = date.getFullYear();
    const format = db.settings.app.date_format;
    let out = format === 'MM/DD/YYYY' ? `${mm}/${dd}/${yyyy}`
        : format === 'YYYY-MM-DD' ? `${yyyy}-${mm}-${dd}`
        : format === 'D MMM YYYY' ? `${date.getDate()} ${MONTHS[date.getMonth()]} ${yyyy}`
        : `${dd}/${mm}/${yyyy}`;
    if (withTime) {
        let hours = date.getHours();
        const minutes = String(date.getMinutes()).padStart(2, '0');
        if (db.settings.app.time_format === '12') {
            const suffix = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            out += ` ${hours}:${minutes} ${suffix}`;
        } else {
            out += ` ${String(hours).padStart(2, '0')}:${minutes}`;
        }
    }
    return out;
}

export function fmtRel(iso) {
    if (!iso) return '—';
    const seconds = (Date.now() - new Date(iso)) / 1000;
    if (seconds < 60) return 'just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
    if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
    return fmtDate(iso);
}

export function initials(user) {
    return ((user?.first_name || '?')[0] + (user?.last_name || '')[0]).toUpperCase();
}

export function flag(iso) {
    return [...iso].map((ch) => String.fromCodePoint(127397 + ch.charCodeAt(0))).join('');
}

export function logActivity(action, description) {
    const me = currentUser();
    db.activity.unshift({
        id: 'a' + Date.now(),
        user_id: me?.id,
        actor: me?.username || 'system',
        action,
        description,
        created_at: new Date().toISOString(),
    });
    save();
}

let toastSeq = 0;

export function toast(message, kind = 'success') {
    const item = { id: ++toastSeq, message, kind };
    ui.toasts.push(item);
    if (kind !== 'error') setTimeout(() => dismissToast(item.id), 4000);
}

export function dismissToast(id) {
    const index = ui.toasts.findIndex((item) => item.id === id);
    if (index >= 0) ui.toasts.splice(index, 1);
}

export function openModal(options) {
    ui.modal = options;
}

export function closeModal() {
    ui.modal = null;
}

export function passwordRules(value) {
    const min = db.settings.security.pwd_min;
    return [
        [`At least ${min} characters`, value.length >= min],
        ['One uppercase letter', /[A-Z]/.test(value)],
        ['One lowercase letter', /[a-z]/.test(value)],
        ['One digit', /[0-9]/.test(value)],
        ['One symbol', /[^A-Za-z0-9]/.test(value)],
    ];
}

export function permissionGroups() {
    const groups = {};
    for (const permission of db.permissions) {
        (groups[permission.resource] ||= []).push(permission);
    }
    return groups;
}
