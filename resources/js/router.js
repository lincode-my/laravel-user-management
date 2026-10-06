import { createRouter, createWebHistory } from 'vue-router';
import { bootstrap, can, currentUser, ui } from './store';
import LoginPage from './pages/LoginPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import UsersPage from './pages/UsersPage.vue';
import UserFormPage from './pages/UserFormPage.vue';
import RolesPage from './pages/RolesPage.vue';
import RoleFormPage from './pages/RoleFormPage.vue';
import PermissionsPage from './pages/PermissionsPage.vue';
import PermissionFormPage from './pages/PermissionFormPage.vue';
import ActivityPage from './pages/ActivityPage.vue';
import ProfilePage from './pages/ProfilePage.vue';
import SettingsPage from './pages/SettingsPage.vue';
import ErrorPage from './pages/ErrorPage.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'login', component: LoginPage, meta: { guest: true, title: 'Sign in' } },
        { path: '/dashboard', name: 'dashboard', component: DashboardPage, meta: { title: 'Dashboard', crumb: 'Home' } },
        { path: '/users', name: 'users', component: UsersPage, meta: { title: 'User Management', crumb: 'Home / Users', perm: 'user.read' } },
        { path: '/users/new', name: 'user-create', component: UserFormPage, meta: { title: 'New User', crumb: 'Home / Users', perm: 'user.create' } },
        {
            path: '/users/:id',
            name: 'user-form',
            component: UserFormPage,
            meta: {
                title: 'User',
                crumb: 'Home / Users',
                perm: (to) => (to.query.view === '1' ? 'user.read' : 'user.update'),
            },
        },
        { path: '/roles', name: 'roles', component: RolesPage, meta: { title: 'Role Management', crumb: 'Home / Roles', perm: 'role.read' } },
        { path: '/roles/new', name: 'role-create', component: RoleFormPage, meta: { title: 'New Role', crumb: 'Home / Roles', perm: 'role.create' } },
        {
            path: '/roles/:id',
            name: 'role-form',
            component: RoleFormPage,
            meta: {
                title: 'Role',
                crumb: 'Home / Roles',
                perm: (to) => (to.query.view === '1' ? 'role.read' : 'role.update'),
            },
        },
        { path: '/permissions', name: 'permissions', component: PermissionsPage, meta: { title: 'Permission Management', crumb: 'Home / Permissions', perm: 'permission.read' } },
        { path: '/permissions/new', name: 'permission-create', component: PermissionFormPage, meta: { title: 'New Permission', crumb: 'Home / Permissions', perm: 'permission.create' } },
        { path: '/permissions/:id', name: 'permission-form', component: PermissionFormPage, meta: { title: 'Edit Permission', crumb: 'Home / Permissions', perm: 'permission.update' } },
        { path: '/activity', name: 'activity', component: ActivityPage, meta: { title: 'Activity Log', crumb: 'Home / Activity Log', perm: 'activity-log.read' } },
        { path: '/profile', name: 'profile', component: ProfilePage, meta: { title: 'My Profile', crumb: 'Home / My Profile', perm: 'profile.read' } },
        { path: '/settings', name: 'settings', component: SettingsPage, meta: { title: 'Setting', crumb: 'Home / Setting', perm: 'setting.read' } },
        { path: '/403', name: 'forbidden', component: ErrorPage, meta: { title: 'Access denied', crumb: 'Home', code: 403 } },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: ErrorPage, meta: { title: 'Not found', crumb: 'Home', code: 404 } },
    ],
    scrollBehavior() {
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    ui.pageTitle = '';
    ui.dropdown = null;
    ui.drawer = false;

    try {
        await bootstrap();
    } catch {
        return { name: 'login' };
    }

    if (to.meta.guest) {
        if (currentUser()) return { name: 'dashboard' };
        return true;
    }

    if (!currentUser()) return { name: 'login' };

    const perm = typeof to.meta.perm === 'function' ? to.meta.perm(to) : to.meta.perm;
    if (perm && !can(perm)) {
        return { name: 'forbidden', query: { need: perm } };
    }

    return true;
});

export default router;
