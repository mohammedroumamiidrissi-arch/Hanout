import { useI18nStore } from '../stores/i18n';

export function useT() {
    const i18n = useI18nStore();
    return {
        t: (key, params) => i18n.t(key, params),
        i18n,
    };
}
