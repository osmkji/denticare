import { Sun, Moon } from 'lucide-react';
import { useTheme } from '@/Contexts/ThemeContext';
import useTranslation from '@/Hooks/useTranslation';

export default function ThemeToggle({ className = '', variant = 'button' }) {
    const { isDark, toggleTheme } = useTheme();
    const { t } = useTranslation();

    if (variant === 'pill') {
        return (
            <button
                type="button"
                onClick={toggleTheme}
                aria-label={isDark ? t('Passer au mode clair') : t('Passer au mode sombre')}
                title={isDark ? t('Passer au mode clair') : t('Passer au mode sombre')}
                className={`flex items-center justify-between w-full px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-200 border ${
                    isDark
                        ? 'bg-slate-800/80 border-slate-700 text-slate-200 hover:bg-slate-800'
                        : 'bg-slate-100 border-slate-200 text-slate-700 hover:bg-slate-200'
                } ${className}`}
            >
                <div className="flex items-center gap-2">
                    {isDark ? (
                        <Moon className="w-4 h-4 text-cyan-400 fill-cyan-400/20" />
                    ) : (
                        <Sun className="w-4 h-4 text-amber-500 fill-amber-500/20" />
                    )}
                    <span className="text-[11px] font-bold">
                        {isDark ? t('Mode Sombre') : t('Mode Clair')}
                    </span>
                </div>
                <div
                    className={`w-7 h-4 rounded-full transition-colors relative flex items-center p-0.5 ${
                        isDark ? 'bg-[#2a9d8f]' : 'bg-slate-300'
                    }`}
                >
                    <div
                        className={`w-3 h-3 rounded-full bg-white shadow-xs transition-transform transform ${
                            isDark ? 'ltr:translate-x-3 rtl:-translate-x-3' : 'translate-x-0'
                        }`}
                    />
                </div>
            </button>
        );
    }

    return (
        <button
            type="button"
            onClick={toggleTheme}
            aria-label={isDark ? t('Passer au mode clair') : t('Passer au mode sombre')}
            title={isDark ? t('Passer au mode clair') : t('Passer au mode sombre')}
            className={`p-2 rounded-xl border transition-all duration-200 flex items-center justify-center ${
                isDark
                    ? 'bg-slate-800 border-slate-700 text-amber-300 hover:bg-slate-700 hover:text-amber-200'
                    : 'bg-slate-100 border-slate-200 text-slate-700 hover:bg-slate-200 hover:text-slate-900'
            } ${className}`}
        >
            <span className="sr-only">{t('Changer de thème')}</span>
            {isDark ? (
                <Sun className="w-4 h-4 transition-transform duration-300 rotate-0 hover:rotate-45 text-amber-400" />
            ) : (
                <Moon className="w-4 h-4 transition-transform duration-300 -rotate-12 hover:rotate-0 text-slate-600" />
            )}
        </button>
    );
}

