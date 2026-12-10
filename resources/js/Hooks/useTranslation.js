import { useCallback } from 'react';
import { usePage } from '@inertiajs/react';

export function useTranslation() {
    const { translations = {}, locale = 'fr', is_rtl = false } = usePage().props;

    const t = useCallback(
        (key, replacements = {}) => {
            let text = Object.prototype.hasOwnProperty.call(translations, key)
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

    return {
        t,
        locale,
        isRtl: Boolean(is_rtl) || locale === 'ar',
    };
}

export default useTranslation;
