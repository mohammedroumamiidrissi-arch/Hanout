function meta(name, fallback = '') {
    const el = document.querySelector(`meta[name="${name}"]`);
    return el?.content?.trim() || fallback;
}

// Read once at module load so all imports get the same value.
export const ADMIN_PATH = meta('admin-path', 'mgmt-x7k2').replace(/^\/+|\/+$/g, '');
export const ADMIN_BASE = `/${ADMIN_PATH}`;
export const ADMIN_LOGIN = `${ADMIN_BASE}/login`;
export const ADMIN_DASHBOARD = `${ADMIN_BASE}/dashboard`;
