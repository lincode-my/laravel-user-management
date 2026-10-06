import { reactive } from 'vue';
import { download, firstError, request } from './api';
import { DEFAULT_SETTINGS, PRESETS } from './mock';

const SETTINGS_KEY = 'admintpl.settings.v1';
const TOKEN_KEYS = ['primary', 'primary_contrast', 'secondary', 'accent', 'success', 'warning', 'danger', 'sidebar_bg', 'content_bg'];

function loadSettings() {
    const defaults = structuredClone(DEFAULT_SETTINGS);

    try {
        const saved = localStorage.getItem(SETTINGS_KEY) || localStorage.getItem('admintpl.db.v1');
        if (!saved) return defaults;
        const parsed = JSON.parse(saved);
        const settings = parsed.settings ?? parsed;
        if (!settings?.theme) return defaults;

        return {
            theme: { ...defaults.theme, ...settings.theme },
            app: { ...defaults.app, ...settings.app },
            security: { ...defaults.security, ...settings.security },
            notification: { ...defaults.notification, ...settings.notification },
            data: { ...defaults.data, ...settings.data },
            system: { ...defaults.system, ...settings.system },
        };
    } catch {
        return defaults;
    }
}

export const db = reactive({
    users: [],
    roles: [],
    permissions: [],
    activity: [],
    notifications: [],
    settings: loadSettings(),
    session: { user: null },
});

export const ui = reactive({
    toasts: [],
    modal: null,
    collapsed: localStorage.getItem('admintpl.collapsed') === '1',
    drawer: false,
    dropdown: null,
    pageTitle: '',
});

let bootstrapped = false;
let bootstrapping = null;

export function save() {
    try {
        localStorage.setItem(SETTINGS_KEY, JSON.stringify(db.settings));
    } catch {
        /* quota */
    }
}

export function currentUser() {
    return db.session.user;
}

export function currentRole() {
    const user = currentUser();
    if (!user?.role_code) return null;

    return {
        code: user.role_code,
        name: user.role_name,
        status: user.role_status,
    };
}

export function effectiveCodes() {
    const role = currentRole();
    if (!role || role.status !== 'Active') return [];

    return currentUser()?.permissions ?? [];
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

export function logActivity() {
    // Settings still call this. Appearance is kept locally until that module has an API.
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

function applySession(body) {
    db.session.user = {
        ...body.data,
        permissions: body.permissions ?? [],
    };
}

export async function refreshSession() {
    applySession(await request('GET', '/api/session'));
}

async function loadUsers() {
    if (!can('user.read')) {
        db.users = [];
        return;
    }
    db.users = (await request('GET', '/api/users')).data;
}

async function loadRoles() {
    if (!can('role.read') && !can('user.read') && !can('user.create') && !can('user.update')) {
        db.roles = [];
        return;
    }
    db.roles = (await request('GET', '/api/roles')).data;
}

async function loadPermissions() {
    if (!can('permission.read') && !can('role.create') && !can('role.update') && !can('role.assign_permission')) {
        db.permissions = [];
        return;
    }
    db.permissions = (await request('GET', '/api/permissions')).data;
}

async function loadActivity() {
    if (!can('activity-log.read')) {
        db.activity = [];
        return;
    }
    db.activity = (await request('GET', '/api/activity')).data;
}

export async function loadCatalog() {
    await Promise.all([loadUsers(), loadRoles(), loadPermissions(), loadActivity()]);
}

export function bootstrap() {
    if (bootstrapped) return bootstrapping ?? Promise.resolve();
    bootstrapped = true;
    bootstrapping = (async () => {
        try {
            await refreshSession();
            await loadCatalog();
        } catch (error) {
            db.session.user = null;
            if (error.status !== 401) {
                bootstrapped = false;
                bootstrapping = null;
                throw error;
            }
        }
    })();

    return bootstrapping;
}

export async function signIn(login, password, remember) {
    applySession(await request('POST', '/api/login', { login, password, remember }));
    await loadCatalog();
    bootstrapped = true;
}

export async function signOut() {
    await request('POST', '/api/logout');
    db.session.user = null;
    db.users = [];
    db.roles = [];
    db.permissions = [];
    db.activity = [];
}

async function refreshWrites() {
    await refreshSession();
    await loadCatalog();
}

export async function saveUser(payload, id) {
    const body = id
        ? await request('PUT', `/api/users/${id}`, payload)
        : await request('POST', '/api/users', payload);
    await refreshWrites();
    return body.data;
}

export async function deleteUser(id) {
    await request('DELETE', `/api/users/${id}`);
    await refreshWrites();
}

export async function restoreUser(id) {
    await request('POST', `/api/users/${id}/restore`);
    await refreshWrites();
}

export async function updateUserStatus(id, status) {
    await request('PATCH', `/api/users/${id}/status`, { status });
    await refreshWrites();
}

export async function resetUserPassword(id) {
    return request('POST', `/api/users/${id}/password-reset`);
}

export async function exportUsers() {
    await download('/api/users/export', 'users.csv');
}

export async function fetchUser(id) {
    const body = await request('GET', `/api/users/${id}`);
    const index = db.users.findIndex((user) => user.id === body.data.id);
    if (index === -1) db.users.push(body.data);
    else db.users.splice(index, 1, body.data);
    return body.data;
}

export async function saveRole(payload, id) {
    const body = id
        ? await request('PUT', `/api/roles/${id}`, payload)
        : await request('POST', '/api/roles', payload);
    await refreshWrites();
    return body.data;
}

export async function deleteRole(id) {
    await request('DELETE', `/api/roles/${id}`);
    await refreshWrites();
}

export async function duplicateRole(id) {
    const body = await request('POST', `/api/roles/${id}/duplicate`);
    await refreshWrites();
    return body.data;
}

export async function fetchRole(id) {
    const body = await request('GET', `/api/roles/${id}`);
    const index = db.roles.findIndex((role) => role.id === body.data.id);
    if (index === -1) db.roles.push(body.data);
    else db.roles.splice(index, 1, body.data);
    return body.data;
}

export async function savePermission(payload, id) {
    const body = id
        ? await request('PUT', `/api/permissions/${id}`, payload)
        : await request('POST', '/api/permissions', payload);
    await refreshWrites();
    return body.data;
}

export async function deletePermission(id) {
    await request('DELETE', `/api/permissions/${id}`);
    await refreshWrites();
}

export async function detachPermission(id) {
    await request('POST', `/api/permissions/${id}/detach`);
    await refreshWrites();
}

export async function fetchPermission(id) {
    const body = await request('GET', `/api/permissions/${id}`);
    const index = db.permissions.findIndex((permission) => permission.id === body.data.id);
    if (index === -1) db.permissions.push(body.data);
    else db.permissions.splice(index, 1, body.data);
    return body.data;
}

export async function saveProfile(payload) {
    const body = await request('PUT', '/api/profile', payload);
    Object.assign(db.session.user, body.data);
    await loadActivity();
    return body.data;
}

export async function changePassword(payload) {
    const body = await request('PUT', '/api/profile/password', payload);
    await loadActivity();
    return body;
}

export async function saveThemePreset(themePreset) {
    const body = await request('PATCH', '/api/profile/theme', { theme_preset: themePreset || null });
    Object.assign(db.session.user, body.data);
    applyTheme();
    return body.data;
}

export { firstError };
