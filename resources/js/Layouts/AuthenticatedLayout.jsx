import { useState, useEffect } from 'react';
import ApplicationLogo from '@/Components/ApplicationLogo';
import UpgradeModal from '@/Components/UpgradeModal';
import QuickPatientModal from '@/Components/QuickPatientModal';
import QuickAppointmentModal from '@/Components/QuickAppointmentModal';
import ThemeToggle from '@/Components/ThemeToggle';
import LanguageSwitcher from '@/Components/LanguageSwitcher';
import ChatWidget from '@/Components/ChatWidget';
import useTranslation from '@/Hooks/useTranslation';
import { Link, usePage, router } from '@inertiajs/react';

export default function AuthenticatedLayout({ header, children, patientsList = [], dentistsList = [] }) {
    const { auth, flash } = usePage().props;
    const { t } = useTranslation();
    const user = auth.user;
    const cabinet = auth.cabinet;

    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [showUpgradeModal, setShowUpgradeModal] = useState(false);
    const [upgradeData, setUpgradeData] = useState(null);
    const [showQuickPatientModal, setShowQuickPatientModal] = useState(false);
    const [showQuickAppointmentModal, setShowQuickAppointmentModal] = useState(false);

    // Détection automatique des notifications d'upgrade
    useEffect(() => {
        if (flash?.upgrade_required) {
            setUpgradeData(flash.upgrade_required);
            setShowUpgradeModal(true);
        }
    }, [flash]);

    // Permutation rapide entre dentiste et assistante pour la démonstration
    const handleQuickSwitch = (targetEmail) => {
        router.post(route('login'), {
            email: targetEmail,
            password: 'password',
            remember: true,
        });
    };

    const canSeeAppointments = user?.is_dentist || user?.permissions?.manage_appointments || user?.permissions?.manage_waiting_room;
    const canSeePatients = user?.is_dentist || user?.permissions?.manage_patients;
    const canSeePayments = user?.is_dentist || user?.permissions?.record_payments || user?.permissions?.view_daily_cash;
    const canSeeAccounting = user?.is_dentist || user?.permissions?.can_view_accounting;
    const canSeeStock = user?.is_dentist || user?.permissions?.can_manage_stock;

    const navLinks = [
        {
            name: t('Tableau de bord'),
            href: route('dashboard'),
            active: route().current('dashboard'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
            ),
        },
        ...(canSeeAppointments ? [{
            name: t('Agenda'),
            href: route('appointments.index'),
            active: route().current('appointments.*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            ),
        }] : []),
        ...(canSeePatients ? [{
            name: t('Patients'),
            href: route('patients.index'),
            active: route().current('patients.*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            ),
        }] : []),
        ...(canSeePayments ? [{
            name: t('Facturation'),
            href: route('payments.index'),
            active: route().current('payments.*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            ),
        }] : []),
        ...(canSeeAccounting ? [{
            name: t('Comptabilité'),
            href: route('accounting.index'),
            active: route().current('accounting.*'),
            badge: cabinet && !cabinet.can_view_accounting ? 'PRO' : null,
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            ),
        }] : []),
        ...(canSeeStock ? [{
            name: t('Stock'),
            href: route('stock.index'),
            active: route().current('stock.*'),
            badge: cabinet && !cabinet.can_manage_stock ? 'PRO' : null,
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            ),
        }] : []),
        ...(user?.is_dentist ? [{
            name: t('Équipe & Accès'),
            href: route('team.index'),
            active: route().current('team.*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            ),
        }, {
            name: t('Documents & PDF'),
            href: route('settings.branding'),
            active: route().current('settings.branding*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                </svg>
            ),
        }] : []),
        {
            name: t('Paramètres'),
            href: route('cabinet.settings'),
            active: route().current('cabinet.*'),
            icon: (
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            ),
        },
    ];

    return (
        <div className="min-h-screen bg-[#f8fafc] dark:bg-[#090d16] text-slate-800 dark:text-slate-100 font-sans flex transition-colors duration-200">
            {/* Upgrade Modal Global */}
            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={upgradeData}
            />

            {/* Quick Modals triggered from Permanent Sidebar Buttons */}
            <QuickPatientModal
                show={showQuickPatientModal}
                onClose={() => setShowQuickPatientModal(false)}
                onUpgradeRequired={() => setShowUpgradeModal(true)}
            />

            <QuickAppointmentModal
                show={showQuickAppointmentModal}
                onClose={() => setShowQuickAppointmentModal(false)}
                patients={patientsList}
                dentists={dentistsList}
            />

            {/* BARRE LATÉRALE FIXE (SIDEBAR) */}
            <aside className={`fixed inset-y-0 start-0 z-50 w-64 bg-white dark:bg-slate-900 border-e border-slate-200/80 dark:border-slate-800 shadow-sm flex flex-col justify-between transition-all duration-300 ease-in-out ${mobileMenuOpen ? 'translate-x-0' : 'ltr:-translate-x-full rtl:translate-x-full'} md:!translate-x-0`}>
                {/* Haut de la Sidebar : Logo & Actions Rapides */}
                <div className="p-5 flex-1 flex flex-col overflow-y-auto">
                    {/* Brand Header */}
                    <div className="pb-5 border-b border-slate-100 dark:border-slate-800/80">
                        <Link href={route('dashboard')} className="flex items-center gap-2.5">
                            <div className="w-10 h-10 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] text-white flex items-center justify-center shadow-md shadow-[#0f4c5c]/25 dark:shadow-cyan-950/40">
                                <svg className="w-6 h-6 text-white" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2C9.5 2 8 3.5 7 5C6 6.5 5 11 5 11C5 14 6 17 7 20C7.5 21.5 9 22 10 22C11 22 11.5 21 12 19.5C12.5 21 13 22 14 22C15 22 16.5 21.5 17 20C18 17 19 14 19 11C19 8 18 6.5 17 5C16 3.5 14.5 2 12 2ZM11 7H13V10H16V12H13V15H11V12H8V10H11V7Z" />
                                </svg>
                            </div>
                            <div>
                                <span className="text-xl font-black tracking-tight text-[#0f4c5c] dark:text-cyan-300 flex items-center">
                                    Denti<span className="text-[#2a9d8f] dark:text-[#2a9d8f]">Care</span>
                                </span>
                                <div className="text-[10px] uppercase font-bold tracking-wider text-slate-400 dark:text-slate-500 -mt-1">
                                    {t('Cabinet Dentaire')}
                                </div>
                            </div>
                        </Link>

                        {/* Cabinet Badge & Plan Info */}
                        <div className="mt-3.5 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                            <div className="truncate">
                                <p className="font-bold text-slate-800 dark:text-slate-200 text-[11px] truncate">
                                    {cabinet?.name || 'Cabinet DentiCare'}
                                </p>
                                <p className="text-[10px] text-slate-400 dark:text-slate-500 capitalize">
                                    {t('Forfait :plan', { plan: cabinet?.plan || 'free' })}
                                </p>
                            </div>
                            <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${cabinet?.is_free
                                    ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/50 dark:border-amber-800/50'
                                    : 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200/50 dark:border-emerald-800/50'
                                }`}>
                                {cabinet?.is_free ? `${cabinet?.patient_count || 0}/50` : t('Illimité')}
                            </span>
                        </div>
                    </div>

                    {/* DEUX BOUTONS D'ACTION RAPIDE EN PERMANENCE */}
                    <div className="py-4 space-y-2 border-b border-slate-100 dark:border-slate-800/80">
                        {(user?.is_dentist || user?.permissions?.manage_patients) && (
                            <button
                                type="button"
                                onClick={() => setShowQuickPatientModal(true)}
                                className="w-full py-2.5 px-3.5 rounded-xl bg-[#0f4c5c] hover:bg-[#0a3540] dark:bg-[#146c82] dark:hover:bg-[#0f4c5c] text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 dark:shadow-cyan-950/30 transition-all duration-200 flex items-center justify-center gap-2 group"
                            >
                                <span className="text-base leading-none font-bold text-[#2a9d8f] group-hover:text-white transition">+</span>
                                <span>{t('Nouveau Patient')}</span>
                            </button>
                        )}

                        {(user?.is_dentist || user?.permissions?.manage_appointments) && (
                            <button
                                type="button"
                                onClick={() => setShowQuickAppointmentModal(true)}
                                className="w-full py-2.5 px-3.5 rounded-xl bg-[#2a9d8f] hover:bg-[#21867a] dark:bg-[#2a9d8f] dark:hover:bg-[#21867a] text-white font-bold text-xs shadow-md shadow-[#2a9d8f]/20 transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>{t('Nouveau RDV')}</span>
                            </button>
                        )}
                    </div>

                    {/* LIENS DE NAVIGATION */}
                    <nav className="py-4 space-y-1">
                        <div className="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 px-3 mb-2">
                            {t('Menu Principal')}
                        </div>
                        {navLinks.map((link) => (
                            <Link
                                key={link.name}
                                href={link.href}
                                className={`flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all duration-200 ${link.active
                                        ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white shadow-sm'
                                        : 'text-slate-600 dark:text-slate-400 hover:text-[#0f4c5c] dark:hover:text-cyan-300 hover:bg-slate-100 dark:hover:bg-slate-800/60'
                                    }`}
                            >
                                <span className={link.active ? 'text-[#2a9d8f] dark:text-cyan-300' : 'text-slate-400 dark:text-slate-500'}>
                                    {link.icon}
                                </span>
                                <span className="flex-1">{link.name}</span>
                                {link.badge && (
                                    <span className="ms-auto px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-amber-400/90 text-slate-950">
                                        {link.badge}
                                    </span>
                                )}
                            </Link>
                        ))}
                    </nav>

                    {/* Theme & Language Switcher in Sidebar */}
                    <div className="pt-2 pb-3 space-y-2">
                        <LanguageSwitcher className="w-full justify-between" compact />
                        <ThemeToggle variant="pill" />
                    </div>

                    {/* Demo RBAC Switcher Shortcut */}
                    <div className="mt-auto pt-4 border-t border-slate-100 dark:border-slate-800/80">
                        <div className="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800">
                            <div className="text-[10px] font-black uppercase text-slate-400 dark:text-slate-400 mb-1.5 flex items-center justify-between">
                                <span>{t('Rôle RBAC Actuel :')}</span>
                                <span className={`font-bold ${user.is_dentist ? 'text-[#0f4c5c] dark:text-cyan-300' : 'text-indigo-600 dark:text-indigo-400'}`}>
                                    {user.is_dentist ? t('Dentiste') : t('Assistante')}
                                </span>
                            </div>
                            <div className="grid grid-cols-2 gap-1.5">
                                <button
                                    onClick={() => handleQuickSwitch('dentiste@denticare.fr')}
                                    className={`py-1 px-1.5 text-[10px] font-bold rounded-lg transition-all duration-200 ${user.is_dentist
                                            ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white'
                                            : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'
                                        }`}
                                >
                                    {t('Dentiste')}
                                </button>
                                <button
                                    onClick={() => handleQuickSwitch('assistante@denticare.fr')}
                                    className={`py-1 px-1.5 text-[10px] font-bold rounded-lg transition-all duration-200 ${user.is_assistant
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'
                                        }`}
                                >
                                    {t('Assistante')}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Bas de la Sidebar : Profil Utilisateur & Déconnexion */}
                <div className="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/90">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2.5 truncate">
                            <div className={`w-8 h-8 rounded-lg flex items-center justify-center font-black text-xs text-white shrink-0 ${user.is_dentist ? 'bg-[#0f4c5c] dark:bg-[#146c82]' : 'bg-indigo-600'
                                }`}>
                                {user.name.split(' ').map(n => n[0]).join('').slice(0, 2)}
                            </div>
                            <div className="truncate">
                                <p className="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{user.name}</p>
                                <p className="text-[10px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider">
                                    {user.is_dentist ? t('Praticien Titulaire') : t('Assistante Dentaire')}
                                </p>
                            </div>
                        </div>

                        <Link
                            href={route('logout')}
                            method="post"
                            as="button"
                            className="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                            title={t('Se déconnecter')}
                        >
                            <svg className="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </aside>

            {/* Backdrop Mobile */}
            {mobileMenuOpen && (
                <div
                    onClick={() => setMobileMenuOpen(false)}
                    className="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm md:hidden"
                />
            )}

            {/* CONTENU PRINCIPAL DÉCALÉ (md:ps-64) */}
            <div className="flex-1 md:ps-64 flex flex-col min-h-screen">
                {/* Barre supérieure mobile / info */}
                <header className="h-16 bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30 transition-colors duration-200">
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                            className="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 md:hidden"
                        >
                            <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <div className="flex items-center gap-2">
                            <span className="w-2 h-2 rounded-full bg-[#2a9d8f] animate-pulse"></span>
                            <span className="text-xs font-bold text-slate-700 dark:text-slate-200">{cabinet?.name}</span>
                            <span className="text-slate-300 dark:text-slate-700 hidden sm:inline">•</span>
                            <span className="text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:inline">{t('Cabinet ouvert')}</span>
                        </div>
                    </div>

                    <div className="flex items-center gap-2.5 sm:gap-3">
                        {/* Sélecteur de langue (FR | AR | EN) + Theme Switcher */}
                        <LanguageSwitcher compact className="hidden md:inline-flex" />
                        <ThemeToggle />

                        {cabinet?.is_free && (
                            <button
                                onClick={() => {
                                    setUpgradeData({
                                        message: `Cabinet à ${cabinet?.patient_count || 0}/50 patients sur le plan Gratuit.`,
                                    });
                                    setShowUpgradeModal(true);
                                }}
                                className="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/70 text-amber-800 dark:text-amber-200 text-xs font-bold hover:bg-amber-100 dark:hover:bg-amber-900/60 transition"
                            >
                                <span>⚡ {t('Passer à DentiCare Pro')}</span>
                            </button>
                        )}

                        <div className="text-end hidden sm:block">
                            <span className="text-xs font-bold text-slate-800 dark:text-slate-200">{user.name}</span>
                            <span className="text-[10px] text-slate-400 dark:text-slate-500 block -mt-0.5 capitalize">
                                {user.is_dentist ? t('Dentiste') : t('Assistante')}
                            </span>
                        </div>
                    </div>
                </header>

                {/* Messages Flash */}
                {flash?.success && (
                    <div className="max-w-7xl mx-auto w-full px-4 sm:px-6 pt-4">
                        <div className="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-center gap-2 shadow-sm">
                            <span className="text-emerald-600 dark:text-emerald-400 font-black">✓</span>
                            <span>{flash.success}</span>
                        </div>
                    </div>
                )}

                {flash?.error && (
                    <div className="max-w-7xl mx-auto w-full px-4 sm:px-6 pt-4">
                        <div className="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold flex items-center gap-2 shadow-sm">
                            <span className="text-rose-600 dark:text-rose-400 font-black">✕</span>
                            <span>{flash.error}</span>
                        </div>
                    </div>
                )}

                {/* Optional Custom Header Slot */}
                {header && (
                    <div className="bg-white dark:bg-slate-900 border-b border-slate-200/60 dark:border-slate-800 shadow-xs py-4 px-4 sm:px-6 transition-colors duration-200">
                        <div className="max-w-7xl mx-auto">
                            {header}
                        </div>
                    </div>
                )}

                {/* Page Content */}
                <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
                    {children}
                </main>

                {/* Assistant IA Multilingue Flottant (DentiCare Assistant) */}
                <ChatWidget />
            </div>
        </div>
    );
}
