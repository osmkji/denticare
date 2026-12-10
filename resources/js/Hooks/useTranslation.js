import { useCallback, useMemo } from 'react';
import { usePage } from '@inertiajs/react';

const INTL_LOCALE_MAP = {
    fr: 'fr-FR',
    ar: 'ar-MA',
    en: 'en-GB',
};

export function useTranslation() {
    const { translations = {}, locale = 'fr', is_rtl = false } = usePage().props;

    const intlLocale = useMemo(() => INTL_LOCALE_MAP[locale] || 'fr-FR', [locale]);

    const t = useCallback(
        (key, replacements = {}) => {
            let text =
                translations && Object.prototype.hasOwnProperty.call(translations, key)
                    ? translations[key]
                    : key;

            if (replacements && typeof replacements === 'object') {
                Object.entries(replacements).forEach(([placeholder, value]) => {
                    text = text.replace(new RegExp(`:${placeholder}`, 'g'), String(value ?? ''));
                });
            }

            return text;
        },
        [translations]
    );

    const formatDate = useCallback(
        (value, options = {}) => {
            if (!value) return '—';
            const date = value instanceof Date ? value : new Date(value);
            if (Number.isNaN(date.getTime())) return '—';
            return date.toLocaleDateString(intlLocale, options);
        },
        [intlLocale]
    );

    const formatTime = useCallback(
        (value, options = { hour: '2-digit', minute: '2-digit' }) => {
            if (!value) return '—';
            const date = value instanceof Date ? value : new Date(value);
            if (Number.isNaN(date.getTime())) return '—';
            return date.toLocaleTimeString(intlLocale, options);
        },
        [intlLocale]
    );

    const formatNumber = useCallback(
        (value, decimals = 2) => {
            return Number(value || 0).toLocaleString(intlLocale, {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
        },
        [intlLocale]
    );

    return {
        t,
        locale,
        intlLocale,
        isRtl: Boolean(is_rtl) || locale === 'ar',
        formatDate,
        formatTime,
        formatNumber,
    };
}

export default useTranslation;
