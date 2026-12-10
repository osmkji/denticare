import React from 'react';
import { router } from '@inertiajs/react';
import useTranslation from '@/Hooks/useTranslation';

const LOCALES = [
    { code: 'fr', label: 'FR', flag: '🇫🇷', name: 'Français' },
    { code: 'ar', label: 'AR', flag: '🇲🇦', name: 'العربية' },
    { code: 'en', label: 'EN', flag: '🇬🇧', name: 'English' },
];

export default function LanguageSwitcher({ className = '', compact = false }) {
    const { locale } = useTranslation();

    const handleSwitch = (code) => {
        if (code === locale) {
            return;
        }

        const targetUrl = typeof route === 'function' ? route('locale.update') : '/locale';

        router.post(
            targetUrl,
            { locale: code },
            {
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    document.documentElement.lang = code;
                    document.documentElement.dir = code === 'ar' ? 'rtl' : 'ltr';
                },
            }
        );
    };

    return (
        <div
            role="group"
            aria-label="Sélecteur de langue"
            className={`inline-flex items-center gap-0.5 rounded-xl bg-slate-100 dark:bg-slate-800/90 border border-slate-200/80 dark:border-slate-700/80 p-1 ${className}`}
        >
            {LOCALES.map((item) => {
                const isActive = locale === item.code;
                return (
                    <button
                        key={item.code}
                        type="button"
                        onClick={() => handleSwitch(item.code)}
                        title={item.name}
                        className={`inline-flex items-center justify-center gap-1 rounded-lg font-semibold transition-all ${
                            compact ? 'px-2 py-1 text-[11px]' : 'px-2.5 py-1 text-xs'
                        } ${
                            isActive
                                ? 'bg-white dark:bg-slate-900 text-teal-700 dark:text-teal-300 shadow-sm ring-1 ring-slate-200/70 dark:ring-slate-700'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                        }`}
                    >
                        <span aria-hidden="true" className="text-xs leading-none">
                            {item.flag}
                        </span>
                        <span>{item.label}</span>
                    </button>
                );
            })}
        </div>
    );
}
