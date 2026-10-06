<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Icon from './Icon.vue';
import { can, currentRole, currentUser, db, firstError, fmtRel, initials, resolvedMode, saveTheme, signOut, toast, ui } from '../store';

const route = useRoute();
const router = useRouter();

const nav = [
    { to: '/dashboard', icon: 'dashboard', label: 'Dashboard', perm: null },
    { to: '/users', icon: 'users', label: 'User Management', perm: 'user.read' },
    { to: '/roles', icon: 'roles', label: 'Role Management', perm: 'role.read' },
    { to: '/permissions', icon: 'key', label: 'Permission Management', perm: 'permission.read' },
    { to: '/activity', icon: 'activity', label: 'Activity Log', perm: 'activity-log.read' },
    { to: '/settings', icon: 'settings', label: 'Setting', perm: 'setting.read' },
];

const visibleNav = computed(() => nav.filter((item) => !item.perm || can(item.perm)));
const me = computed(() => currentUser());
const role = computed(() => currentRole());
const title = computed(() => ui.pageTitle || route.meta.title || 'Dashboard');
const crumb = computed(() => route.meta.crumb || 'Home');
const unread = computed(() => db.notifications.filter((item) => !item.is_read).length);
const modeIcon = computed(() => resolvedMode() === 'dark' ? 'moon' : 'sun');
const isMobileNav = ref(window.innerWidth <= 1024);
const menuLabel = computed(() => {
    if (isMobileNav.value) return ui.drawer ? 'Close menu' : 'Open menu';
    return ui.collapsed ? 'Expand menu' : 'Collapse menu';
});

function isActive(path) {
    return route.path === path || route.path.startsWith(path + '/');
}

function toggleNav() {
    ui.dropdown = null;
    if (isMobileNav.value) ui.drawer = !ui.drawer;
    else {
        ui.collapsed = !ui.collapsed;
        localStorage.setItem('admintpl.collapsed', ui.collapsed ? '1' : '0');
    }
    syncBody();
}

function closeDrawer() {
    ui.drawer = false;
}

function syncBody() {
    isMobileNav.value = window.innerWidth <= 1024;
    if (!isMobileNav.value) ui.drawer = false;
    document.body.classList.toggle('collapsed', ui.collapsed && !isMobileNav.value);
    document.body.classList.toggle('drawer', ui.drawer && isMobileNav.value);
}

function toggleDropdown(name, event) {
    event.stopPropagation();
    ui.dropdown = ui.dropdown === name ? null : name;
}

function onDocumentClick() {
    ui.dropdown = null;
}

function onKeydown(event) {
    if (event.key !== 'Escape' || ui.modal) return;
    if (ui.dropdown) {
        ui.dropdown = null;
        return;
    }
    if (ui.drawer) closeDrawer();
}

async function toggleMode() {
    if (db.settings.theme.lock) {
        toast('Theme is locked to the company default.', 'error');
        return;
    }
    const next = resolvedMode() === 'dark' ? 'light' : 'dark';
    try {
        await saveTheme({ theme_mode: next });
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

function markRead(item) {
    item.is_read = true;
}

function markAll() {
    db.notifications.forEach((item) => { item.is_read = true; });
    ui.dropdown = null;
}

async function logout() {
    ui.dropdown = null;
    try {
        await signOut();
        router.push('/');
    } catch (error) {
        toast(firstError(error), 'error');
    }
}

watch(() => ui.drawer, syncBody);

onMounted(() => {
    syncBody();
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', syncBody);
});
onUnmounted(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', syncBody);
    document.body.classList.remove('collapsed', 'drawer');
});
</script>

<template>
    <div class="app">
        <button v-if="ui.drawer" class="drawer-backdrop" type="button" aria-label="Close menu" @click="closeDrawer"></button>
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-mark">{{ db.settings.app.short_name }}</div>
                <div class="brand-name">{{ db.settings.app.name }}</div>
                <button v-if="ui.drawer" class="icon-btn sidebar-close" type="button" aria-label="Close menu" @click="closeDrawer"><Icon name="x" /></button>
            </div>
            <nav class="nav">
                <div class="nav-label">Main</div>
                <RouterLink
                    v-for="item in visibleNav"
                    :key="item.to"
                    :to="item.to"
                    :class="{ active: isActive(item.to) }"
                    :title="item.label"
                >
                    <Icon :name="item.icon" />
                    <span class="nav-text">{{ item.label }}</span>
                </RouterLink>
            </nav>
            <div class="sidebar-foot"><span>{{ db.settings.app.footer }} · v{{ db.settings.app.version }}</span></div>
        </aside>
        <div class="main">
            <header class="topbar">
                <button class="icon-btn" type="button" :aria-label="menuLabel" :aria-expanded="isMobileNav ? ui.drawer : !ui.collapsed" @click="toggleNav"><Icon :name="ui.drawer ? 'x' : 'menu'" /></button>
                <div class="topbar-heading">
                    <div class="crumb">{{ crumb }}</div>
                    <div class="page-title">{{ title }}</div>
                </div>
                <div class="spacer"></div>
                <span v-if="db.settings.app.environment !== 'Production'" class="env-strip">{{ db.settings.app.environment }}</span>
                <button class="icon-btn" type="button" title="Light / dark" @click="toggleMode"><Icon :name="modeIcon" /></button>
                <div class="menu-anchor" @click.stop>
                    <button class="icon-btn" type="button" aria-label="Notifications" @click="toggleDropdown('bell', $event)">
                        <Icon name="bell" />
                        <span v-if="unread" class="badge-dot">{{ unread }}</span>
                    </button>
                    <div v-if="ui.dropdown === 'bell'" class="dropdown">
                        <div class="dd-head">Notifications<button class="btn btn-sm btn-ghost" type="button" @click="markAll">Mark all as read</button></div>
                        <div v-if="!db.notifications.length" class="dd-item">No notifications</div>
                        <div
                            v-for="item in db.notifications.slice(0, 5)"
                            :key="item.id"
                            class="dd-item"
                            :class="{ unread: !item.is_read }"
                            @click="markRead(item)"
                        >
                            <div style="flex:1"><b>{{ item.title }}</b><p>{{ item.body }}</p></div>
                            <time>{{ fmtRel(item.created_at) }}</time>
                        </div>
                        <div class="dd-foot">Recent notices</div>
                    </div>
                </div>
                <div class="menu-anchor" @click.stop>
                    <button class="profile-btn" type="button" @click="toggleDropdown('profile', $event)">
                        <div class="avatar">{{ initials(me) }}</div>
                        <div class="who"><b>{{ me?.first_name }} {{ me?.last_name }}</b><span>{{ role ? role.name : 'No role' }}</span></div>
                        <Icon name="chev" :size="14" />
                    </button>
                    <div v-if="ui.dropdown === 'profile'" class="dropdown narrow">
                        <RouterLink class="menu-row" to="/profile" @click="ui.dropdown = null"><Icon name="user" :size="16" />My Profile</RouterLink>
                        <RouterLink class="menu-row" to="/profile?tab=password" @click="ui.dropdown = null"><Icon name="lock" :size="16" />Change Password</RouterLink>
                        <a class="menu-row" href="#" @click.prevent="logout"><Icon name="logout" :size="16" />Logout</a>
                    </div>
                </div>
            </header>
            <main class="content">
                <slot />
            </main>
        </div>
    </div>
</template>
