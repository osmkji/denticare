import React from 'react';
import { router } from '@inertiajs/react';
import useTranslation from '@/Hooks/useTranslation';

function FlagIcon({ code }) {
    if (code === 'fr') {
        return (
            <svg viewBox="0 0 18 12" className="w-3.5 h-2.5 rounded-[2px] shrink-0 ring-1 ring-black/10" aria-hidden="true">
                <rect width="6" height="12" x="0" fill="#002395" />
                <rect width="6" height="12" x="6" fill="#FFFFFF" />
                <rect width="6" height="12" x="12" fill="#ED2939" />
            </svg>
        );
    }

    if (code === 'ar') {
        return (
            <svg viewBox="0 0 18 12" className="w-3.5 h-2.5 rounded-[2px] shrink-0 ring-1 ring-black/10" aria-hidden="true">
                <rect width="18" height="12" fill="#C1272D" />
                <polygon
                    points="9,2.7 9.75,5 12.15,5 10.2,6.4 10.95,8.7 9,7.3 7.05,8.7 7.8,6.4 5.85,5 8.25,5"
                    fill="none"
                    stroke="#006233"
                    strokeWidth="0.85"
                />
            </svg>
        );
    }

    return (
        <svg viewBox="0 0 18 12" className="w-3.5 h-2.5 rounded-[2px] shrink-0 ring-1 ring-black/10" aria-hidden="true">
            <rect width="18" height="12" fill="#012169" />
            <path d="M0,0 L18,12 M18,0 L0,12" stroke="#FFFFFF" strokeWidth="2.2" />
            <path d="M0,0 L18,12 M18,0 L0,12" stroke="#C8102E" strokeWidth="1" />
            <path d="M9,0 V12 M0,6 H18" stroke="#FFFFFF" strokeWidth="3.2" />
            <path d="M9,0 V12 M0,6 H18" stroke="#C8102E" strokeWidth="1.8" />
        </svg>
    );
}

const LOCALES = [
    { code: 'fr', label: 'FR', name: 'Français' },
    { code: 'ar', label: 'AR', name: 'العربية' },
    { code: 'en', label: 'EN', name: 'English' },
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
                        className={`inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition-all ${
                            compact ? 'px-2 py-1 text-[11px]' : 'px-2.5 py-1 text-xs'
                        } ${
                            isActive
                                ? 'bg-white dark:bg-slate-900 text-teal-700 dark:text-teal-300 shadow-sm ring-1 ring-slate-200/70 dark:ring-slate-700'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                        }`}
                    >
                        <FlagIcon code={item.code} />
                        <span>{item.label}</span>
                    </button>
                );
            })}
        </div>
    );
}
