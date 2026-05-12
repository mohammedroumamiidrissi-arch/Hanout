import axios from 'axios';
import { ADMIN_LOGIN } from './config';

const api = axios.create({
    baseURL: '/api',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('admin_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (res) => res,
    (err) => {
        if (err?.response?.status === 401) {
            localStorage.removeItem('admin_token');
            localStorage.removeItem('admin_user');
            if (!window.location.pathname.startsWith(ADMIN_LOGIN)) {
                window.location.href = `${ADMIN_LOGIN}?redirect=${encodeURIComponent(window.location.pathname)}`;
            }
        }
        return Promise.reject(err);
    }
);

export default api;
