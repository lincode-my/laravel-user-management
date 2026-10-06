export const PRESETS = {
    'Default Blue': { primary: '#2563EB', primary_contrast: '#FFFFFF', secondary: '#64748B', accent: '#0EA5E9', success: '#16A34A', warning: '#D97706', danger: '#DC2626', sidebar_bg: '#0F172A', content_bg: '#F8FAFC' },
    'Corporate Navy': { primary: '#1E3A8A', primary_contrast: '#FFFFFF', secondary: '#475569', accent: '#0369A1', success: '#15803D', warning: '#B45309', danger: '#B91C1C', sidebar_bg: '#0B1B3A', content_bg: '#F5F7FB' },
    Emerald: { primary: '#059669', primary_contrast: '#FFFFFF', secondary: '#4B5563', accent: '#0D9488', success: '#15803D', warning: '#CA8A04', danger: '#DC2626', sidebar_bg: '#064E3B', content_bg: '#F6FBF8' },
    Slate: { primary: '#334155', primary_contrast: '#FFFFFF', secondary: '#64748B', accent: '#0EA5E9', success: '#16A34A', warning: '#D97706', danger: '#DC2626', sidebar_bg: '#1E293B', content_bg: '#F8FAFC' },
    Violet: { primary: '#7C3AED', primary_contrast: '#FFFFFF', secondary: '#6B7280', accent: '#C026D3', success: '#16A34A', warning: '#D97706', danger: '#E11D48', sidebar_bg: '#2E1065', content_bg: '#FAF8FF' },
    Amber: { primary: '#D97706', primary_contrast: '#FFFFFF', secondary: '#78716C', accent: '#EA580C', success: '#16A34A', warning: '#CA8A04', danger: '#DC2626', sidebar_bg: '#292524', content_bg: '#FFFBF5' },
};

export const COUNTRIES = [
    ['+60', 'MY', 'Malaysia'],
    ['+65', 'SG', 'Singapore'],
    ['+62', 'ID', 'Indonesia'],
    ['+66', 'TH', 'Thailand'],
    ['+63', 'PH', 'Philippines'],
    ['+84', 'VN', 'Vietnam'],
    ['+61', 'AU', 'Australia'],
    ['+44', 'GB', 'United Kingdom'],
    ['+1', 'US', 'United States'],
];

export const TIMEZONES = [
    'Asia/Kuala_Lumpur', 'Asia/Singapore', 'Asia/Jakarta', 'Asia/Bangkok', 'Asia/Manila',
    'Asia/Tokyo', 'Asia/Shanghai', 'Asia/Kolkata', 'Australia/Sydney', 'Europe/London',
    'Europe/Berlin', 'America/New_York', 'America/Los_Angeles', 'UTC',
];

export const THEME_TOKENS = [
    ['primary', 'Primary', 'Primary buttons, active menu item, links, focus ring'],
    ['primary_contrast', 'Primary contrast', 'Text on primary surfaces'],
    ['secondary', 'Secondary', 'Secondary buttons, tags, subtle accents'],
    ['accent', 'Accent', 'Highlights, charts, badges'],
    ['success', 'Success', 'Active badges, success toasts'],
    ['warning', 'Warning', 'Pending badges, warning toasts'],
    ['danger', 'Danger', 'Delete actions, error toasts'],
    ['sidebar_bg', 'Sidebar background', 'The side menu surface'],
    ['content_bg', 'Content background', 'Page surface behind cards'],
];

const PERMISSIONS = [
    ['user.read', 'View users', 'Users list and detail, plus the side menu item'],
    ['user.create', 'Create user', 'New User button and the create form'],
    ['user.update', 'Edit user', 'Edit action and the edit form'],
    ['user.delete', 'Delete user', 'Delete action (soft delete)'],
    ['user.restore', 'Restore user', 'Restore action on deleted rows'],
    ['user.export', 'Export users', 'Export button on the list toolbar'],
    ['user.reset_password', 'Reset user password', 'Reset Password action'],
    ['role.read', 'View roles', 'Roles list and the side menu item'],
    ['role.create', 'Create role', 'New Role button'],
    ['role.update', 'Edit role', 'Edit action on a role'],
    ['role.delete', 'Delete role', 'Delete action on a role'],
    ['role.assign_permission', 'Assign permissions', 'Permissions tab inside the role editor'],
    ['permission.read', 'View permissions', 'Permissions list and the side menu item'],
    ['permission.create', 'Create permission', 'New Permission button'],
    ['permission.update', 'Edit permission', 'Edit action on a permission'],
    ['permission.delete', 'Delete permission', 'Delete action on a permission'],
    ['setting.read', 'View settings', 'Settings page and the side menu item'],
    ['setting.update_appearance', 'Change theme', 'Saving the Appearance tab'],
    ['setting.update_localisation', 'Change timezone and formats', 'Saving the Localisation tab'],
    ['setting.update_branding', 'Change branding', 'Saving the Branding tab'],
    ['setting.update_security', 'Change security policy', 'Saving the Security tab'],
    ['profile.read', 'View own profile', 'My Profile page'],
    ['profile.update', 'Edit own profile', 'Saving My Profile'],
    ['activity-log.read', 'View activity log', 'Activity log page and the dashboard activity card'],
];

const ROLES = [
    { code: 'SUPER_ADMIN', name: 'Super Administrator', description: 'Unrestricted access. Cannot be edited or deleted.', status: 'Active', is_system: true },
    { code: 'ADMIN', name: 'Administrator', description: 'Runs the console day to day, without touching the permission catalogue.', status: 'Active', is_system: true },
    { code: 'MANAGER', name: 'Manager', description: 'Manages people, reads everything else.', status: 'Active', is_system: false },
    { code: 'VIEWER', name: 'Viewer', description: 'Read-only across every module.', status: 'Active', is_system: false },
];

const ROLE_PERMS = {
    SUPER_ADMIN: PERMISSIONS.map((p) => p[0]),
    ADMIN: PERMISSIONS.map((p) => p[0]).filter((c) => !['permission.create', 'permission.update', 'permission.delete', 'setting.update_security'].includes(c)),
    MANAGER: ['user.read', 'user.create', 'user.update', 'user.export', 'role.read', 'profile.read', 'profile.update', 'activity-log.read'],
    VIEWER: ['user.read', 'role.read', 'permission.read', 'setting.read', 'profile.read', 'profile.update'],
};

const FIRST = ['Lin', 'Aisha', 'Wei', 'Daniel', 'Priya', 'Hakim', 'Mei', 'Arjun', 'Sofia', 'Tan', 'Nurul', 'Kelvin', 'Ravi', 'Grace', 'Faizal', 'Yee', 'Anita', 'Joshua', 'Siti', 'Marcus', 'Chloe', 'Ismail', 'Hui', 'Devi', 'Bryan', 'Farah', 'Jason', 'Lela', 'Amir', 'Serene', 'Kumar', 'Natasha', 'Wen', 'Zul', 'Carmen', 'Hadi', 'Ying', 'Raj', 'Nadia', 'Victor'];
const LAST = ['Cheng', 'Rahman', 'Lim', 'Tan', 'Nair', 'Osman', 'Wong', 'Menon', 'Garcia', 'Lee', 'Ibrahim', 'Goh', 'Pillai', 'Chong', 'Yusof', 'Ng', 'Sharma', 'Koh', 'Aziz', 'Teo'];
const CC = [['+60', 'MY'], ['+65', 'SG'], ['+62', 'ID'], ['+66', 'TH']];
const STATUSES = ['Active', 'Active', 'Active', 'Active', 'Active', 'Active', 'Inactive', 'Pending', 'Active', 'Suspended'];

function daysAgo(n) {
    return new Date(Date.now() - n * 864e5).toISOString();
}

function seedUsers() {
    const out = [];
    for (let i = 0; i < 40; i++) {
        const first = FIRST[i];
        const last = LAST[i % LAST.length];
        const cc = CC[i % CC.length];
        const created = 365 - Math.round(i * 8.4);
        out.push({
            id: 'u' + (i + 1),
            username: (first + '.' + last).toLowerCase(),
            first_name: first,
            last_name: last,
            email: (first + '.' + last).toLowerCase() + '@acme.example',
            country_code: cc[0],
            country_iso: cc[1],
            phone_number: String(120000000 + i * 918273).slice(0, 9),
            role_code: i === 0 ? 'SUPER_ADMIN' : (i < 4 ? 'ADMIN' : (i < 14 ? 'MANAGER' : 'VIEWER')),
            status: i === 0 ? 'Active' : STATUSES[i % STATUSES.length],
            last_login_at: (i === 0 ? 'Active' : STATUSES[i % STATUSES.length]) === 'Pending' ? null : daysAgo(i % 17),
            created_at: daysAgo(created),
            updated_at: daysAgo(Math.max(0, created - 30)),
            deleted_at: (i === 31 || i === 35 || i === 38) ? daysAgo(i % 12) : null,
            theme_preset: null,
        });
    }
    return out;
}

const ACTIONS = [
    ['user.created', 'Created user {u}'],
    ['user.updated', 'Updated user {u}'],
    ['role.updated', 'Changed permissions on role MANAGER'],
    ['setting.changed', 'Changed theme.primary from #2563EB to #0E7490'],
    ['auth.login_failed', 'Failed login attempt for {u}'],
    ['auth.login', 'Signed in'],
    ['user.deleted', 'Deleted user {u}'],
    ['permission.created', 'Created permission report.export'],
];

function seedActivity(users) {
    const out = [];
    for (let i = 0; i < 30; i++) {
        const action = ACTIONS[i % ACTIONS.length];
        const actor = users[(i * 3) % 14];
        const target = users[(i * 7) % users.length];
        out.push({
            id: 'a' + (i + 1),
            user_id: actor.id,
            actor: actor.username,
            action: action[0],
            description: action[1].replace('{u}', target.username),
            created_at: daysAgo(i * 3 + (i % 4)),
        });
    }
    return out;
}

function seedNotifications() {
    return [
        { id: 'n1', title: 'New user awaiting approval', body: 'nurul.ibrahim registered and is pending activation.', is_read: false, created_at: daysAgo(0.02) },
        { id: 'n2', title: 'Role permissions changed', body: 'MANAGER gained user.export.', is_read: false, created_at: daysAgo(0.3) },
        { id: 'n3', title: 'Account locked', body: 'victor.aziz was suspended after 5 failed sign-ins.', is_read: true, created_at: daysAgo(1) },
        { id: 'n4', title: 'Theme updated', body: 'The company palette was changed to Corporate Navy.', is_read: true, created_at: daysAgo(3) },
        { id: 'n5', title: 'Export ready', body: 'Your user export of 40 rows is ready to download.', is_read: true, created_at: daysAgo(6) },
        { id: 'n6', title: 'Maintenance window', body: 'Scheduled maintenance this Sunday, 02:00 to 04:00.', is_read: true, created_at: daysAgo(9) },
    ];
}

export const DEFAULT_SETTINGS = {
    theme: {
        preset: 'Default Blue',
        mode: 'light',
        radius: 'rounded',
        density: 'comfortable',
        font: 'Inter',
        lock: false,
        ...PRESETS['Default Blue'],
    },
    app: {
        name: 'Acme Admin',
        short_name: 'AA',
        logo: null,
        favicon: null,
        login_tagline: 'Sign in to manage your organisation',
        footer: '© 2026 Acme Sdn Bhd',
        support_email: 'support@acme.example',
        timezone: 'Asia/Kuala_Lumpur',
        date_format: 'DD/MM/YYYY',
        time_format: '24',
        week_start: 'Monday',
        locale: 'en',
        number_format: '1,234.56',
        currency: 'MYR',
        environment: 'Production',
        version: '1.0.0',
        url: 'https://admin.acme.example',
    },
    security: {
        pwd_min: 8,
        pwd_upper: true,
        pwd_lower: true,
        pwd_digit: true,
        pwd_symbol: true,
        pwd_expiry_days: 0,
        pwd_history: 3,
        lockout_attempts: 5,
        lockout_minutes: 30,
        session_timeout: 60,
        concurrent_sessions: true,
        force_change_first_login: true,
        two_factor: 'optional',
        ip_allowlist: '',
    },
    notification: {
        smtp_host: 'smtp.acme.example',
        smtp_port: 587,
        smtp_encryption: 'TLS',
        sender_name: 'Acme Admin',
        sender_email: 'no-reply@acme.example',
        on_user_created: true,
        on_password_reset: true,
        on_role_changed: true,
        on_lockout: true,
        retention_days: 90,
    },
    data: {
        page_size: 25,
        max_export_rows: 5000,
        audit_retention_days: 365,
        purge_deleted_days: 0,
        export_range_cap_days: 365,
    },
    system: {
        maintenance: false,
        maintenance_message: 'We are back shortly.',
    },
};

export function buildDb() {
    const users = seedUsers();
    return {
        users,
        roles: ROLES.map((role, i) => ({
            id: 'r' + (i + 1),
            ...role,
            permissions: ROLE_PERMS[role.code].slice(),
            created_at: daysAgo(400 - i * 10),
            updated_at: daysAgo(20 + i * 3),
            deleted_at: null,
        })),
        permissions: PERMISSIONS.map((permission, i) => ({
            id: 'p' + (i + 1),
            code: permission[0],
            name: permission[1],
            description: permission[2],
            resource: permission[0].split('.')[0],
            action: permission[0].split('.')[1],
            status: 'Active',
            is_system: true,
            created_at: daysAgo(400),
            updated_at: daysAgo(400 - i),
        })),
        activity: seedActivity(users),
        notifications: seedNotifications(),
        settings: structuredClone(DEFAULT_SETTINGS),
        session: { user_id: 'u1', view_as: 'SUPER_ADMIN' },
    };
}
