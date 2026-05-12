import { defineStore } from 'pinia';
import en from '../i18n/en.js';
import fr from '../i18n/fr.js';
import ar from '../i18n/ar.js';

const STORAGE_KEY = 'hanout_lang';

export const LOCALES = {
    en: { code: 'en', label: 'English', short: 'EN', flag: '🇬🇧', dir: 'ltr' },
    fr: { code: 'fr', label: 'Français', short: 'FR', flag: '🇫🇷', dir: 'ltr' },
    ar: { code: 'ar', label: 'العربية', short: 'AR', flag: '🇲🇦', dir: 'rtl' },
};

const dictionaries = { en, fr, ar };

function detectInitial() {
    const stored = localStorage.getItem(STORAGE_KEY);
    if (stored && LOCALES[stored]) return stored;
    const nav = (navigator.language || 'en').slice(0, 2).toLowerCase();
    return LOCALES[nav] ? nav : 'en';
}

function applyDirection(code) {
    const locale = LOCALES[code];
    if (!locale) return;
    document.documentElement.setAttribute('lang', code);
    document.documentElement.setAttribute('dir', locale.dir);
    document.body.classList.toggle('font-arabic', code === 'ar');
}

function lookup(dict, key) {
    return key.split('.').reduce((o, k) => (o && o[k] !== undefined ? o[k] : null), dict);
}

export const useI18nStore = defineStore('i18n', {
    state: () => ({
        locale: detectInitial(),
    }),

    getters: {
        current: (s) => LOCALES[s.locale],
        isRtl: (s) => LOCALES[s.locale].dir === 'rtl',
    },

    actions: {
        init() {
            applyDirection(this.locale);
        },
        set(code) {
            if (!LOCALES[code]) return;
            this.locale = code;
            localStorage.setItem(STORAGE_KEY, code);
            applyDirection(code);
        },
        t(key, params = {}) {
            const dict = dictionaries[this.locale] || en;
            let str = lookup(dict, key);
            if (str == null) {
                str = lookup(en, key) ?? key;
            }
            // {param} interpolation
            return Object.keys(params).reduce(
                (acc, k) => acc.replace(new RegExp(`{${k}}`, 'g'), params[k]),
                str
            );
        },
    },
});
