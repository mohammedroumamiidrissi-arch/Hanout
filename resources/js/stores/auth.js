import { defineStore } from 'pinia';
import api from '../api';

const TOKEN_KEY = 'admin_token';
const USER_KEY = 'admin_user';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem(TOKEN_KEY) || null,
        user: JSON.parse(localStorage.getItem(USER_KEY) || 'null'),
        loading: false,
        error: null,
    }),

    getters: {
        isAuthenticated: (s) => !!s.token,
    },

    actions: {
        async login(email, password) {
            this.loading = true;
            this.error = null;
            try {
                const { data } = await api.post('/auth/login', { email, password });
                this.token = data.token;
                this.user = data.user;
                localStorage.setItem(TOKEN_KEY, data.token);
                localStorage.setItem(USER_KEY, JSON.stringify(data.user));
                return true;
            } catch (e) {
                this.error = e?.response?.data?.message
                    || e?.response?.data?.errors?.email?.[0]
                    || 'Login failed.';
                return false;
            } finally {
                this.loading = false;
            }
        },

        async logout() {
            try { await api.post('/admin/logout'); } catch {}
            this.token = null;
            this.user = null;
            localStorage.removeItem(TOKEN_KEY);
            localStorage.removeItem(USER_KEY);
        },
    },
});
