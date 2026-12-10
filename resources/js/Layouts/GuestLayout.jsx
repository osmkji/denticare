import LanguageSwitcher from '@/Components/LanguageSwitcher';
import ThemeToggle from '@/Components/ThemeToggle';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-slate-50 dark:bg-[#090d16] text-slate-800 dark:text-slate-100 pt-6 sm:justify-center sm:pt-0 transition-colors duration-200">
            <div className="absolute top-4 end-4 flex items-center gap-2">
                <LanguageSwitcher compact />
                <ThemeToggle />
            </div>

            <div className="flex flex-col items-center">
                <Link href="/" className="flex items-center gap-2.5">
                    <div className="w-12 h-12 rounded-2xl bg-[#0f4c5c] dark:bg-[#146c82] text-white flex items-center justify-center shadow-lg shadow-[#0f4c5c]/25 dark:shadow-cyan-950/40">
                        <svg className="w-7 h-7 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C9.5 2 8 3.5 7 5C6 6.5 5 11 5 11C5 14 6 17 7 20C7.5 21.5 9 22 10 22C11 22 11.5 21 12 19.5C12.5 21 13 22 14 22C15 22 16.5 21.5 17 20C18 17 19 14 19 11C19 8 18 6.5 17 5C16 3.5 14.5 2 12 2ZM11 7H13V10H16V12H13V15H11V12H8V10H11V7Z" />
                        </svg>
                    </div>
                    <span className="text-2xl font-black tracking-tight text-[#0f4c5c] dark:text-cyan-300">
                        Denti<span className="text-[#2a9d8f]">Care</span>
                    </span>
                </Link>
            </div>

            <div className="mt-6 w-full overflow-hidden bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-6 py-6 shadow-md sm:max-w-md sm:rounded-2xl transition-colors duration-200">
                {children}
            </div>
        </div>
    );
}
