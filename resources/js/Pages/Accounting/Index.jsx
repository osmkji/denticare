import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import UpgradeModal from '@/Components/UpgradeModal';
import QuickPatientPaymentModal from '@/Components/QuickPatientPaymentModal';
import WhatsAppButton from '@/Components/WhatsAppButton';
import useTranslation from '@/Hooks/useTranslation';
import { Head, Link, router, useForm } from '@inertiajs/react';

function RevenueExpensesBarChart({ data = [], formatNumber, t }) {
    const [hoveredIndex, setHoveredIndex] = useState(null);

    if (!data || data.length === 0) {
        return (
            <div className="h-56 flex items-center justify-center text-xs text-slate-400">
                {t('Aucune donnée disponible sur les 6 derniers mois.')}
            </div>
        );
    }

    const maxVal = Math.max(
        100,
        ...data.map((d) => Math.max(Number(d.revenue || 0), Number(d.expenses || 0)))
    );

    return (
        <div className="space-y-4">
            <div className="flex items-center justify-between text-xs">
                <div className="flex items-center gap-4">
                    <span className="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-300">
                        <span className="w-3 h-3 rounded-sm bg-emerald-500 inline-block" />
                        {t('Recettes')}
                    </span>
                    <span className="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-300">
                        <span className="w-3 h-3 rounded-sm bg-rose-500 inline-block" />
                        {t('Dépenses')}
                    </span>
                </div>
                {hoveredIndex !== null && data[hoveredIndex] && (
                    <div className="text-[11px] font-bold bg-slate-100 dark:bg-slate-800 px-3 py-1 rounded-xl text-slate-700 dark:text-slate-200">
                        {data[hoveredIndex].label} :{' '}
                        <span className="text-emerald-600 dark:text-emerald-400">
                            +{formatNumber(data[hoveredIndex].revenue)} {t('DH')}
                        </span>{' '}
                        /{' '}
                        <span className="text-rose-600 dark:text-rose-400">
                            -{formatNumber(data[hoveredIndex].expenses)} {t('DH')}
                        </span>
                    </div>
                )}
            </div>

            <div className="relative h-56 pt-4 pb-6 px-2 border-b border-slate-200 dark:border-slate-800 flex items-end justify-between gap-2 sm:gap-4">
                {[0.25, 0.5, 0.75, 1].map((step) => (
                    <div
                        key={step}
                        className="absolute inset-x-0 border-t border-dashed border-slate-100 dark:border-slate-800/80 pointer-events-none"
                        style={{ bottom: `${24 + step * 165}px` }}
                    />
                ))}

                {data.map((item, idx) => {
                    const revH = Math.max(4, Math.round((Number(item.revenue || 0) / maxVal) * 165));
                    const expH = Math.max(4, Math.round((Number(item.expenses || 0) / maxVal) * 165));

                    return (
                        <div
                            key={item.month}
                            onMouseEnter={() => setHoveredIndex(idx)}
                            onMouseLeave={() => setHoveredIndex(null)}
                            className="relative flex-1 flex flex-col items-center justify-end h-full group cursor-pointer"
                        >
                            <div className="w-full flex items-end justify-center gap-1 sm:gap-1.5 z-10">
                                <div
                                    className="w-4 sm:w-6 bg-emerald-500/90 hover:bg-emerald-500 rounded-t-lg transition-all duration-300 shadow-xs"
                                    style={{ height: `${item.revenue > 0 ? revH : 2}px` }}
                                    title={`${t('Recettes')}: ${formatNumber(item.revenue)} ${t('DH')}`}
                                />
                                <div
                                    className="w-4 sm:w-6 bg-rose-500/85 hover:bg-rose-500 rounded-t-lg transition-all duration-300 shadow-xs"
                                    style={{ height: `${item.expenses > 0 ? expH : 2}px` }}
                                    title={`${t('Dépenses')}: ${formatNumber(item.expenses)} ${t('DH')}`}
                                />
                            </div>
                            <span className="mt-2 text-[10px] sm:text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                {item.label}
                            </span>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

function CategoryDonutChart({ breakdown = [], totalExpenses = 0, formatNumber, t }) {
    const activeCategories = breakdown.filter((c) => Number(c.amount || 0) > 0);
    const radius = 54;
    const circumference = 2 * Math.PI * radius;
    let cumulativePercent = 0;

    return (
        <div className="flex flex-col sm:flex-row items-center gap-6">
            <div className="relative w-40 h-40 shrink-0 flex items-center justify-center">
                <svg className="w-full h-full -rotate-90" viewBox="0 0 140 140">
                    <circle
                        cx="70"
                        cy="70"
                        r={radius}
                        fill="transparent"
                        stroke="currentColor"
                        strokeWidth="18"
                        className="text-slate-100 dark:text-slate-800"
                    />
                    {activeCategories.map((cat) => {
                        const pct = totalExpenses > 0 ? (cat.amount / totalExpenses) * 100 : 0;
                        const strokeDasharray = `${(pct / 100) * circumference} ${circumference}`;
                        const strokeDashoffset = -((cumulativePercent / 100) * circumference);
                        cumulativePercent += pct;

                        return (
                            <circle
                                key={cat.category}
                                cx="70"
                                cy="70"
                                r={radius}
                                fill="transparent"
                                stroke={cat.color}
                                strokeWidth="18"
                                strokeDasharray={strokeDasharray}
                                strokeDashoffset={strokeDashoffset}
                                className="transition-all duration-300"
                            />
                        );
                    })}
                </svg>
                <div className="absolute inset-0 flex flex-col items-center justify-center text-center px-3">
                    <span className="text-[10px] font-bold uppercase text-slate-400">
                        {t('Total')}
                    </span>
                    <span className="text-xs font-black font-mono text-slate-800 dark:text-white">
                        {formatNumber(totalExpenses)}
                    </span>
                    <span className="text-[10px] font-bold text-slate-400">{t('DH')}</span>
                </div>
            </div>

            <div className="flex-1 w-full space-y-2 max-h-48 overflow-y-auto pe-1">
                {activeCategories.length === 0 ? (
                    <p className="text-xs text-slate-400 italic">
                        {t('Aucune dépense enregistrée sur cette période.')}
                    </p>
                ) : (
                    activeCategories.map((cat) => (
                        <div key={cat.category} className="flex items-center justify-between text-xs gap-2">
                            <div className="flex items-center gap-2 min-w-0">
                                <span
                                    className="w-2.5 h-2.5 rounded-full shrink-0"
                                    style={{ backgroundColor: cat.color }}
                                />
                                <span className="truncate font-semibold text-slate-700 dark:text-slate-300">
                                    {cat.icon} {t(cat.label)}
                                </span>
                            </div>
                            <div className="flex items-center gap-2 shrink-0 font-mono">
                                <span className="font-bold text-slate-900 dark:text-white">
                                    {formatNumber(cat.amount)} {t('DH')}
                                </span>
                                <span className="text-[10px] font-bold text-slate-400 w-10 text-end">
                                    {cat.percentage}%
                                </span>
                            </div>
                        </div>
                    ))
                )}
            </div>
        </div>
    );
}

export default function AccountingIndex({
    auth,
    planLocked = false,
    isCashOnlyMode = false,
    initialTab = 'overview',
    filters = {},
    categories = {},
    paymentMethods = {},
    summary = null,
    paymentBreakdown = [],
    categoryBreakdown = [],
    monthlyChart = [],
    expenses = [],
    cashRegister = null,
    unpaidPatients = [],
}) {
    const { t, formatDate, formatNumber } = useTranslation();
    const user = auth.user;
    const cabinet = auth.cabinet;

    const [activeTab, setActiveTab] = useState(isCashOnlyMode ? 'cash' : initialTab);
    const [showUpgradeModal, setShowUpgradeModal] = useState(planLocked);
    const [showExpenseModal, setShowExpenseModal] = useState(false);
    const [previewExpense, setPreviewExpense] = useState(null);
    const [payingPatient, setPayingPatient] = useState(null);
    const [expenseSearch, setExpenseSearch] = useState('');
    const [receivableSearch, setReceivableSearch] = useState('');

    const [period, setPeriod] = useState(filters.period || 'this_month');
    const [customStart, setCustomStart] = useState(filters.start_date || new Date().toISOString().split('T')[0]);
    const [customEnd, setCustomEnd] = useState(filters.end_date || new Date().toISOString().split('T')[0]);
    const [categoryFilter, setCategoryFilter] = useState(filters.category || 'all');
    const [methodFilter, setMethodFilter] = useState(filters.payment_method || 'all');
    const [cashDate, setCashDate] = useState(filters.cash_date || new Date().toISOString().split('T')[0]);

    const expenseForm = useForm({
        title: '',
        category: 'fournitures',
        amount: '',
        expense_date: new Date().toISOString().split('T')[0],
        payment_method: 'especes',
        supplier_name: '',
        reference: '',
        notes: '',
        receipt: null,
    });

    const buildQueryParams = (overrides = {}) => ({
        period,
        start_date: customStart,
        end_date: customEnd,
        category: categoryFilter,
        payment_method: methodFilter,
        cash_date: cashDate,
        tab: activeTab,
        ...overrides,
    });

    const applyFilters = (overrides = {}) => {
        router.get(route('accounting.index'), buildQueryParams(overrides), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handlePeriodChange = (newPeriod) => {
        setPeriod(newPeriod);
        if (newPeriod !== 'custom') {
            applyFilters({ period: newPeriod });
        }
    };

    const handleCashDateChange = (newDate) => {
        setCashDate(newDate);
        applyFilters({ cash_date: newDate, tab: 'cash' });
    };

    const openExpenseModal = (forceCash = false) => {
        expenseForm.reset();
        expenseForm.clearErrors();
        expenseForm.setData({
            title: '',
            category: 'fournitures',
            amount: '',
            expense_date: forceCash ? cashDate : new Date().toISOString().split('T')[0],
            payment_method: forceCash || isCashOnlyMode ? 'especes' : 'especes',
            supplier_name: '',
            reference: '',
            notes: '',
            receipt: null,
        });
        setShowExpenseModal(true);
    };

    const handleStoreExpense = (e) => {
        e.preventDefault();
        expenseForm.post(route('accounting.expenses.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setShowExpenseModal(false);
                expenseForm.reset();
            },
        });
    };

    const handleDeleteExpense = (exp) => {
        if (confirm(t('Confirmez-vous la suppression de la dépense « :title » ?', { title: exp.title }))) {
            router.delete(route('accounting.expenses.destroy', exp.id), {
                preserveScroll: true,
            });
        }
    };

    const exportQueryString = new URLSearchParams({
        period,
        start_date: customStart,
        end_date: customEnd,
    }).toString();

    const filteredExpenses = expenses.filter((exp) => {
        if (!expenseSearch.trim()) return true;
        const q = expenseSearch.toLowerCase();
        return (
            exp.title?.toLowerCase().includes(q) ||
            exp.supplier_name?.toLowerCase().includes(q) ||
            exp.reference?.toLowerCase().includes(q)
        );
    });

    const filteredReceivables = unpaidPatients.filter((p) => {
        if (!receivableSearch.trim()) return true;
        const q = receivableSearch.toLowerCase();
        return p.full_name?.toLowerCase().includes(q) || p.phone?.toLowerCase().includes(q);
    });

    const categoryKeys = Object.keys(categories || {});
    const paymentMethodKeys = Object.keys(paymentMethods || {});

    return (
        <AuthenticatedLayout>
            <Head title={t('Comptabilité & Gestion Financière - DentiCare')} />

            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={{
                    title: t('Débloquez la Comptabilité DentiCare'),
                    message: t('La Comptabilité, le registre des dépenses, le journal de caisse journalier et les exports Expert-Comptable (CSV/PDF) sont inclus dans DentiCare Pro et Clinic.'),
                }}
            />

            {/* Header */}
            <div className="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div className="flex items-center gap-2">
                        <span className="text-[11px] font-black uppercase tracking-wider text-[#2a9d8f] bg-[#2a9d8f]/10 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20">
                            {isCashOnlyMode ? t('Saisie de Caisse Assistante') : t('Comptabilité & Pilotage Financier')}
                        </span>
                        <span className="text-xs text-slate-400">•</span>
                        <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">
                            {cabinet?.name || 'DentiCare'}
                        </span>
                    </div>
                    <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-white mt-1">
                        {isCashOnlyMode ? t('Journal de Caisse Journalier') : t('Comptabilité & Trésorerie du Cabinet')}
                    </h1>
                </div>

                {!planLocked && (
                    <div className="flex flex-wrap items-center gap-2.5">
                        {!isCashOnlyMode && (
                            <>
                                <select
                                    value={period}
                                    onChange={(e) => handlePeriodChange(e.target.value)}
                                    className="text-xs font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                >
                                    <option value="today">{t("Aujourd'hui")}</option>
                                    <option value="this_month">{t('Ce mois')}</option>
                                    <option value="last_month">{t('Mois dernier')}</option>
                                    <option value="this_year">{t('Cette année')}</option>
                                    <option value="custom">{t('Personnalisé')}</option>
                                </select>

                                {period === 'custom' && (
                                    <div className="flex items-center gap-1.5">
                                        <input
                                            type="date"
                                            value={customStart}
                                            onChange={(e) => setCustomStart(e.target.value)}
                                            className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                        <input
                                            type="date"
                                            value={customEnd}
                                            onChange={(e) => setCustomEnd(e.target.value)}
                                            className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => applyFilters({ period: 'custom' })}
                                            className="px-3 py-2 rounded-xl bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold"
                                        >
                                            {t('Appliquer')}
                                        </button>
                                    </div>
                                )}

                                <a
                                    href={`${route('accounting.export-csv')}?${exportQueryString}`}
                                    className="px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition inline-flex items-center gap-1.5"
                                >
                                    <span>📊</span>
                                    <span>{t('Exporter Excel (CSV)')}</span>
                                </a>

                                <a
                                    href={`${route('accounting.export-pdf')}?${exportQueryString}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="px-3.5 py-2.5 rounded-2xl border border-[#2a9d8f]/40 bg-[#2a9d8f]/10 hover:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-[#2a9d8f] font-bold text-xs transition inline-flex items-center gap-1.5"
                                >
                                    <span>🖨️</span>
                                    <span>{t('Bilan PDF')}</span>
                                </a>
                            </>
                        )}

                        <button
                            type="button"
                            onClick={() => openExpenseModal(isCashOnlyMode)}
                            className="px-4 py-2.5 rounded-2xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-1.5"
                        >
                            <span>+</span>
                            <span>{isCashOnlyMode ? t('Nouvelle Sortie Caisse') : t('Nouvelle Dépense')}</span>
                        </button>
                    </div>
                )}
            </div>

            {/* ÉTAT VERROUILLÉ SUR PLAN GRATUIT */}
            {planLocked ? (
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-amber-200 dark:border-amber-800/60 shadow-sm p-8 sm:p-12 text-center max-w-3xl mx-auto">
                    <div className="w-16 h-16 rounded-3xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 flex items-center justify-center text-3xl mx-auto mb-4">
                        🔒
                    </div>
                    <span className="inline-block px-3 py-1 rounded-full text-xs font-black bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 mb-3">
                        {t('Module Pro & Clinic')}
                    </span>
                    <h2 className="text-xl font-black text-slate-900 dark:text-white">
                        {t('Comptabilité & Gestion Financière DentiCare')}
                    </h2>
                    <p className="text-sm text-slate-600 dark:text-slate-400 mt-2 max-w-xl mx-auto leading-relaxed">
                        {t('Suivez automatiquement vos recettes, vos dépenses (labo prothèse, loyer, fournitures), votre bénéfice net réel, le journal de caisse journalier, les reliquats patients et exportez vos bilans PDF / CSV pour votre expert-comptable.')}
                    </p>
                    <button
                        type="button"
                        onClick={() => setShowUpgradeModal(true)}
                        className="mt-6 px-6 py-3 rounded-2xl bg-[#0f4c5c] dark:bg-[#2a9d8f] hover:opacity-95 text-white font-bold text-xs shadow-lg transition inline-flex items-center gap-2"
                    >
                        <span>{t('Passer à DentiCare Pro (199 DH / mois)')}</span>
                        <span className="rtl:rotate-180">→</span>
                    </button>
                </div>
            ) : (
                <>
                    {/* 4 Cartes KPI (Dentiste uniquement) */}
                    {!isCashOnlyMode && summary && (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            {/* Recettes */}
                            <div className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-emerald-200/80 dark:border-emerald-900/60 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                                        {t('Recettes Encaissées')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 flex items-center justify-center text-sm">
                                        📈
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-emerald-700 dark:text-emerald-400 mt-2 font-mono">
                                    {formatNumber(summary.total_revenue)} {t('DH')}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {summary.payments_count} {t('encaissements sur la période')}
                                </p>
                            </div>

                            {/* Dépenses */}
                            <div className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-rose-200/80 dark:border-rose-900/60 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-400">
                                        {t('Total Dépenses')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/60 flex items-center justify-center text-sm">
                                        📉
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-rose-700 dark:text-rose-400 mt-2 font-mono">
                                    {formatNumber(summary.total_expenses)} {t('DH')}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {summary.expenses_count} {t('dépenses enregistrées')}
                                </p>
                            </div>

                            {/* Bénéfice Net */}
                            <div className="bg-gradient-to-br from-[#0f4c5c] to-[#146c82] text-white p-5 rounded-3xl shadow-md shadow-[#0f4c5c]/20">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-teal-100">
                                        {t('Bénéfice Net (Trésorerie)')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center text-sm">
                                        💎
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-white mt-2 font-mono">
                                    {formatNumber(summary.net_profit)} {t('DH')}
                                </div>
                                <p className="text-[11px] text-teal-100/90 mt-1">
                                    {t('Recettes - Dépenses')} ({t(filters.period_label || 'Ce mois')})
                                </p>
                            </div>

                            {/* Reliquats */}
                            <div
                                onClick={() => setActiveTab('receivables')}
                                className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-amber-200/80 dark:border-amber-900/60 shadow-sm cursor-pointer hover:border-amber-400 transition"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-amber-700 dark:text-amber-400">
                                        {t('Reliquats à encaisser')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 flex items-center justify-center text-sm">
                                        ⏳
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-amber-700 dark:text-amber-400 mt-2 font-mono">
                                    {formatNumber(summary.total_unpaid)} {t('DH')}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {summary.unpaid_patients_count} {t('patients avec solde impayé')}
                                </p>
                            </div>
                        </div>
                    )}

                    {/* Onglets de navigation interne */}
                    {!isCashOnlyMode && (
                        <div className="flex items-center gap-2 mb-6 overflow-x-auto pb-1">
                            {[
                                { id: 'overview', icon: '📊', label: t('Vue Globale & Graphiques') },
                                { id: 'expenses', icon: '🧾', label: `${t('Registre des Dépenses')} (${expenses.length})` },
                                { id: 'cash', icon: '💵', label: t('Journal de Caisse (Espèces)') },
                                { id: 'receivables', icon: '⚠️', label: `${t('Suivi des Reliquats Patients')} (${unpaidPatients.length})` },
                            ].map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setActiveTab(tab.id)}
                                    className={`px-4 py-2.5 rounded-2xl text-xs font-bold whitespace-nowrap transition flex items-center gap-2 border ${
                                        activeTab === tab.id
                                            ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white border-[#0f4c5c] dark:border-[#146c82] shadow-sm'
                                            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'
                                    }`}
                                >
                                    <span>{tab.icon}</span>
                                    <span>{tab.label}</span>
                                </button>
                            ))}
                        </div>
                    )}

                    {/* ONGLET 1 : VUE GLOBALE & GRAPHIQUES */}
                    {!isCashOnlyMode && activeTab === 'overview' && (
                        <div className="space-y-6">
                            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
                                <div className="lg:col-span-7 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm">
                                    <h3 className="font-black text-base text-[#0f4c5c] dark:text-white mb-1">
                                        {t('Évolution Recettes vs Dépenses (6 derniers mois)')}
                                    </h3>
                                    <p className="text-xs text-slate-400 mb-4">
                                        {t('Comparatif mensuel des encaissements patients et sorties du cabinet.')}
                                    </p>
                                    <RevenueExpensesBarChart
                                        data={monthlyChart}
                                        formatNumber={formatNumber}
                                        t={t}
                                    />
                                </div>

                                <div className="lg:col-span-5 bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm">
                                    <h3 className="font-black text-base text-[#0f4c5c] dark:text-white mb-1">
                                        {t('Répartition des Dépenses par Catégorie')}
                                    </h3>
                                    <p className="text-xs text-slate-400 mb-5">
                                        {t('Postes de coûts principaux sur la période sélectionnée.')}
                                    </p>
                                    <CategoryDonutChart
                                        breakdown={categoryBreakdown}
                                        totalExpenses={summary?.total_expenses || 0}
                                        formatNumber={formatNumber}
                                        t={t}
                                    />
                                </div>
                            </div>

                            {/* Ventilation par mode de paiement */}
                            <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                                <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                    <div>
                                        <h3 className="font-black text-base text-[#0f4c5c] dark:text-white">
                                            {t('Répartition par Mode de Paiement')}
                                        </h3>
                                        <p className="text-xs text-slate-400">
                                            {t('Synthèse des flux entrants et sortants selon le mode de règlement.')}
                                        </p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x rtl:sm:divide-x-reverse divide-slate-100 dark:divide-slate-800">
                                    {paymentBreakdown.map((item) => (
                                        <div key={item.method} className="p-5 space-y-2">
                                            <div className="flex items-center justify-between">
                                                <span className="font-black text-sm text-slate-800 dark:text-white flex items-center gap-1.5">
                                                    <span>{item.icon}</span>
                                                    <span>{t(item.label)}</span>
                                                </span>
                                                <span className="text-[11px] font-bold text-slate-400">
                                                    {item.receipts_count + item.expenses_count} {t('op.')}
                                                </span>
                                            </div>
                                            <div className="text-xs flex items-center justify-between text-emerald-700 dark:text-emerald-400">
                                                <span>{t('Recettes')}</span>
                                                <span className="font-mono font-bold">+{formatNumber(item.receipts_amount)} {t('DH')}</span>
                                            </div>
                                            <div className="text-xs flex items-center justify-between text-rose-600 dark:text-rose-400">
                                                <span>{t('Dépenses')}</span>
                                                <span className="font-mono font-bold">-{formatNumber(item.expenses_amount)} {t('DH')}</span>
                                            </div>
                                            <div className="pt-2 border-t border-slate-100 dark:border-slate-800 text-xs flex items-center justify-between font-black text-[#0f4c5c] dark:text-cyan-300">
                                                <span>{t('Solde net')}</span>
                                                <span className="font-mono">{formatNumber(item.net_amount)} {t('DH')}</span>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}

                    {/* ONGLET 2 : REGISTRE DES DÉPENSES */}
                    {!isCashOnlyMode && activeTab === 'expenses' && (
                        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div className="flex flex-wrap items-center gap-2.5 flex-1">
                                    <input
                                        type="text"
                                        value={expenseSearch}
                                        onChange={(e) => setExpenseSearch(e.target.value)}
                                        placeholder={t('Rechercher libellé, fournisseur ou N° facture...')}
                                        className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white w-full sm:w-64"
                                    />

                                    <select
                                        value={categoryFilter}
                                        onChange={(e) => {
                                            setCategoryFilter(e.target.value);
                                            applyFilters({ category: e.target.value, tab: 'expenses' });
                                        }}
                                        className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="all">{t('Toutes catégories')}</option>
                                        {categoryKeys.map((key) => (
                                            <option key={key} value={key}>
                                                {categories[key].icon} {t(categories[key].label)}
                                            </option>
                                        ))}
                                    </select>

                                    <select
                                        value={methodFilter}
                                        onChange={(e) => {
                                            setMethodFilter(e.target.value);
                                            applyFilters({ payment_method: e.target.value, tab: 'expenses' });
                                        }}
                                        className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="all">{t('Tous modes')}</option>
                                        {paymentMethodKeys.map((key) => (
                                            <option key={key} value={key}>
                                                {paymentMethods[key].icon} {t(paymentMethods[key].label)}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <button
                                    type="button"
                                    onClick={() => openExpenseModal(false)}
                                    className="px-4 py-2 rounded-xl bg-[#2a9d8f] hover:bg-[#238276] text-white text-xs font-bold transition shrink-0"
                                >
                                    + {t('Ajouter une dépense')}
                                </button>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-start text-xs">
                                    <thead>
                                        <tr className="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400">
                                            <th className="py-3 px-4">{t('Date')}</th>
                                            <th className="py-3 px-4">{t('Libellé & Fournisseur')}</th>
                                            <th className="py-3 px-4">{t('Catégorie')}</th>
                                            <th className="py-3 px-4">{t('Mode')}</th>
                                            <th className="py-3 px-4">{t('Justificatif')}</th>
                                            <th className="py-3 px-4 text-end">{t('Montant (DH)')}</th>
                                            <th className="py-3 px-4 text-end">{t('Actions')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {filteredExpenses.length === 0 ? (
                                            <tr>
                                                <td colSpan="7" className="py-10 text-center text-slate-400">
                                                    {t('Aucune dépense trouvée pour ces critères.')}
                                                </td>
                                            </tr>
                                        ) : (
                                            filteredExpenses.map((exp) => {
                                                const cat = categories[exp.category] || { label: exp.category, icon: '🧾', color: '#64748b' };
                                                const pm = paymentMethods[exp.payment_method] || { label: exp.payment_method, icon: '💳' };

                                                return (
                                                    <tr key={exp.id} className="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                        <td className="py-3 px-4 whitespace-nowrap font-medium text-slate-600 dark:text-slate-300">
                                                            {formatDate(exp.expense_date)}
                                                        </td>
                                                        <td className="py-3 px-4">
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="font-extrabold text-slate-900 dark:text-white">
                                                                    {exp.title}
                                                                </span>
                                                                {exp.is_stock_expense && (
                                                                    <Link
                                                                        href={route('stock.index')}
                                                                        className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800 hover:bg-teal-200 dark:hover:bg-teal-900/70 transition"
                                                                        title={t('Achat généré depuis la Gestion de Stock')}
                                                                    >
                                                                        📦 {t('Stock')}
                                                                    </Link>
                                                                )}
                                                            </div>
                                                            <div className="text-[11px] text-slate-400 flex items-center gap-2">
                                                                {exp.supplier_name && <span>🏢 {exp.supplier_name}</span>}
                                                                {exp.reference && <span className="font-mono">#{exp.reference}</span>}
                                                            </div>
                                                        </td>
                                                        <td className="py-3 px-4 whitespace-nowrap">
                                                            <span
                                                                className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                                                style={{
                                                                    backgroundColor: `${cat.color}15`,
                                                                    borderColor: `${cat.color}35`,
                                                                    color: cat.color,
                                                                }}
                                                            >
                                                                <span>{cat.icon}</span>
                                                                <span>{t(cat.label)}</span>
                                                            </span>
                                                        </td>
                                                        <td className="py-3 px-4 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-300">
                                                            {pm.icon} {t(pm.label)}
                                                        </td>
                                                        <td className="py-3 px-4 whitespace-nowrap">
                                                            {exp.receipt_url ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setPreviewExpense(exp)}
                                                                    className="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-[#0f4c5c] hover:text-white text-slate-700 dark:text-slate-200 font-bold text-[11px] transition"
                                                                >
                                                                    📎 {t('Voir justificatif')}
                                                                </button>
                                                            ) : (
                                                                <span className="text-slate-300 dark:text-slate-600">—</span>
                                                            )}
                                                        </td>
                                                        <td className="py-3 px-4 text-end font-mono font-black text-rose-600 dark:text-rose-400 whitespace-nowrap">
                                                            -{formatNumber(exp.amount)} {t('DH')}
                                                        </td>
                                                        <td className="py-3 px-4 text-end whitespace-nowrap">
                                                            <button
                                                                type="button"
                                                                onClick={() => handleDeleteExpense(exp)}
                                                                className="px-2.5 py-1 rounded-lg text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-xs font-bold transition"
                                                                title={t('Supprimer cette dépense')}
                                                            >
                                                                🗑️
                                                            </button>
                                                        </td>
                                                    </tr>
                                                );
                                            })
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* ONGLET 3 : JOURNAL DE CAISSE (ESPÈCES) */}
                    {(activeTab === 'cash' || isCashOnlyMode) && cashRegister && (
                        <div className="space-y-6">
                            <div className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <h3 className="font-black text-base text-[#0f4c5c] dark:text-white">
                                        {t('Caisse Physique du Cabinet (Espèces)')}
                                    </h3>
                                    <p className="text-xs text-slate-400">
                                        {t('Suivi journalier strict des encaissements et sorties de caisse en liquide.')}
                                    </p>
                                </div>

                                <div className="flex items-center gap-2.5">
                                    <input
                                        type="date"
                                        value={cashDate}
                                        onChange={(e) => handleCashDateChange(e.target.value)}
                                        className="text-xs font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    <button
                                        type="button"
                                        onClick={() => openExpenseModal(true)}
                                        className="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition"
                                    >
                                        - {t('Sortie Espèces')}
                                    </button>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div className="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800">
                                    <span className="text-[11px] font-black uppercase text-slate-400">
                                        {t("Solde d'Ouverture")}
                                    </span>
                                    <div className="text-xl font-black font-mono text-slate-900 dark:text-white mt-1">
                                        {formatNumber(cashRegister.opening_balance)} {t('DH')}
                                    </div>
                                </div>

                                <div className="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-emerald-200 dark:border-emerald-900/60">
                                    <span className="text-[11px] font-black uppercase text-emerald-600 dark:text-emerald-400">
                                        {t('Entrées Espèces (+) :count', { count: `(${cashRegister.in_count})` })}
                                    </span>
                                    <div className="text-xl font-black font-mono text-emerald-700 dark:text-emerald-400 mt-1">
                                        +{formatNumber(cashRegister.cash_in_total)} {t('DH')}
                                    </div>
                                </div>

                                <div className="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-rose-200 dark:border-rose-900/60">
                                    <span className="text-[11px] font-black uppercase text-rose-600 dark:text-rose-400">
                                        {t('Sorties Espèces (-) :count', { count: `(${cashRegister.out_count})` })}
                                    </span>
                                    <div className="text-xl font-black font-mono text-rose-600 dark:text-rose-400 mt-1">
                                        -{formatNumber(cashRegister.cash_out_total)} {t('DH')}
                                    </div>
                                </div>

                                <div className="bg-[#0f4c5c] text-white p-4 rounded-2xl shadow-sm">
                                    <span className="text-[11px] font-black uppercase text-teal-100">
                                        {t('Solde de Clôture (Caisse)')}
                                    </span>
                                    <div className="text-xl font-black font-mono mt-1">
                                        {formatNumber(cashRegister.closing_balance)} {t('DH')}
                                    </div>
                                </div>
                            </div>

                            <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-start text-xs">
                                        <thead>
                                            <tr className="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400">
                                                <th className="py-3 px-4">{t('Heure')}</th>
                                                <th className="py-3 px-4">{t('Type')}</th>
                                                <th className="py-3 px-4">{t('Libellé & Tiers')}</th>
                                                <th className="py-3 px-4">{t('Saisi par')}</th>
                                                <th className="py-3 px-4">{t('Justificatif')}</th>
                                                <th className="py-3 px-4 text-end">{t('Montant (DH)')}</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                            {cashRegister.movements.length === 0 ? (
                                                <tr>
                                                    <td colSpan="6" className="py-10 text-center text-slate-400">
                                                        {t('Aucun mouvement en espèces enregistré pour cette journée.')}
                                                    </td>
                                                </tr>
                                            ) : (
                                                cashRegister.movements.map((mov) => (
                                                    <tr key={mov.id} className="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                        <td className="py-3 px-4 font-mono text-slate-500">{mov.time}</td>
                                                        <td className="py-3 px-4">
                                                            <span
                                                                className={`px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase ${
                                                                    mov.type === 'in'
                                                                        ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300'
                                                                        : 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300'
                                                                }`}
                                                            >
                                                                {mov.type === 'in' ? t('Entrée') : t('Sortie')}
                                                            </span>
                                                        </td>
                                                        <td className="py-3 px-4">
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="font-bold text-slate-900 dark:text-white">
                                                                    {mov.type === 'in' ? t(mov.label) : mov.label}
                                                                </span>
                                                                {mov.is_stock_expense && (
                                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                                                                        📦 {t('Stock')}
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <div className="text-[11px] text-slate-400">
                                                                {mov.third_party} {mov.reference ? `• #${mov.reference}` : ''}
                                                            </div>
                                                        </td>
                                                        <td className="py-3 px-4 text-slate-600 dark:text-slate-300 font-medium">
                                                            {mov.recorded_by}
                                                        </td>
                                                        <td className="py-3 px-4">
                                                            {mov.receipt_url ? (
                                                                <a
                                                                    href={mov.receipt_url}
                                                                    target="_blank"
                                                                    rel="noopener noreferrer"
                                                                    className="text-[#2a9d8f] font-bold hover:underline"
                                                                >
                                                                    📎 {t('Justificatif')}
                                                                </a>
                                                            ) : (
                                                                <span className="text-slate-300 dark:text-slate-600">—</span>
                                                            )}
                                                        </td>
                                                        <td
                                                            className={`py-3 px-4 text-end font-mono font-black whitespace-nowrap ${
                                                                mov.type === 'in'
                                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                                    : 'text-rose-600 dark:text-rose-400'
                                                            }`}
                                                        >
                                                            {mov.type === 'in' ? '+' : '-'}{formatNumber(mov.amount)} {t('DH')}
                                                        </td>
                                                    </tr>
                                                ))
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* ONGLET 4 : SUIVI DES RELIQUATS PATIENTS */}
                    {!isCashOnlyMode && activeTab === 'receivables' && (
                        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h3 className="font-black text-base text-[#0f4c5c] dark:text-white">
                                        {t('Créances & Reliquats Patients à Encaisser')}
                                    </h3>
                                    <p className="text-xs text-slate-400">
                                        {t('Patients ayant un solde restant dû sur leurs actes validés et soins réalisés.')}
                                    </p>
                                </div>

                                <input
                                    type="text"
                                    value={receivableSearch}
                                    onChange={(e) => setReceivableSearch(e.target.value)}
                                    placeholder={t('Rechercher un patient ou téléphone...')}
                                    className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white w-full sm:w-64"
                                />
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-start text-xs">
                                    <thead>
                                        <tr className="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400">
                                            <th className="py-3 px-4">{t('Patient')}</th>
                                            <th className="py-3 px-4">{t('Téléphone')}</th>
                                            <th className="py-3 px-4 text-end">{t('Total Soins')}</th>
                                            <th className="py-3 px-4 text-end">{t('Déjà Réglé')}</th>
                                            <th className="py-3 px-4 text-end">{t('Reliquat Dû')}</th>
                                            <th className="py-3 px-4 text-end">{t('Actions Rapides')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {filteredReceivables.length === 0 ? (
                                            <tr>
                                                <td colSpan="6" className="py-10 text-center text-slate-400">
                                                    {t('Aucun reliquat patient impayé ! Tous les dossiers sont à jour.')}
                                                </td>
                                            </tr>
                                        ) : (
                                            filteredReceivables.map((p) => (
                                                <tr key={p.id} className="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                    <td className="py-3.5 px-4 font-extrabold">
                                                        <Link
                                                            href={route('patients.show', p.id)}
                                                            className="text-[#0f4c5c] dark:text-cyan-300 hover:underline"
                                                        >
                                                            {p.full_name}
                                                        </Link>
                                                    </td>
                                                    <td className="py-3.5 px-4 text-slate-500 font-mono">
                                                        {p.phone || '—'}
                                                    </td>
                                                    <td className="py-3.5 px-4 text-end font-mono font-bold text-slate-700 dark:text-slate-300">
                                                        {formatNumber(p.total_billed)} {t('DH')}
                                                    </td>
                                                    <td className="py-3.5 px-4 text-end font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                                        {formatNumber(p.total_paid)} {t('DH')}
                                                    </td>
                                                    <td className="py-3.5 px-4 text-end font-mono font-black text-amber-700 dark:text-amber-400">
                                                        {formatNumber(p.unpaid_balance)} {t('DH')}
                                                    </td>
                                                    <td className="py-3.5 px-4 text-end whitespace-nowrap">
                                                        <div className="flex items-center justify-end gap-2">
                                                            <button
                                                                type="button"
                                                                onClick={() => setPayingPatient(p)}
                                                                className="px-3 py-1.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] text-white font-bold text-[11px] transition"
                                                            >
                                                                💰 {t('Encaisser')}
                                                            </button>
                                                            <WhatsAppButton
                                                                phone={p.phone}
                                                                patientFirstName={p.first_name}
                                                                dentistName={user.name}
                                                                size="small"
                                                            />
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </>
            )}

            {/* MODALE NOUVELLE DÉPENSE */}
            <Modal show={showExpenseModal} onClose={() => setShowExpenseModal(false)} maxWidth="lg">
                <form onSubmit={handleStoreExpense} className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl">
                    <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                {isCashOnlyMode ? t('Enregistrer une Sortie de Caisse') : t('Nouvelle Dépense du Cabinet')}
                            </h3>
                            <p className="text-xs text-slate-400">
                                {t('Saisissez le montant et joignez le justificatif (facture ou ticket).')}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowExpenseModal(false)}
                            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                        >
                            ✕
                        </button>
                    </div>

                    <div className="mt-5 space-y-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {t('Désignation / Libellé')} *
                            </label>
                            <input
                                type="text"
                                required
                                value={expenseForm.data.title}
                                onChange={(e) => expenseForm.setData('title', e.target.value)}
                                placeholder={t('Ex: Facture Labo Prothèse, Achat Composite, Loyer...')}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            />
                            {expenseForm.errors.title && (
                                <p className="text-rose-500 text-[11px] mt-1">{expenseForm.errors.title}</p>
                            )}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Catégorie')} *
                                </label>
                                <select
                                    value={expenseForm.data.category}
                                    onChange={(e) => expenseForm.setData('category', e.target.value)}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    {categoryKeys.map((key) => (
                                        <option key={key} value={key}>
                                            {categories[key].icon} {t(categories[key].label)}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Montant (DH)')} *
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    value={expenseForm.data.amount}
                                    onChange={(e) => expenseForm.setData('amount', e.target.value)}
                                    className="w-full text-xs font-black font-mono rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                                {expenseForm.errors.amount && (
                                    <p className="text-rose-500 text-[11px] mt-1">{expenseForm.errors.amount}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Date de la dépense')} *
                                </label>
                                <input
                                    type="date"
                                    required
                                    value={expenseForm.data.expense_date}
                                    onChange={(e) => expenseForm.setData('expense_date', e.target.value)}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Mode de paiement')} *
                                </label>
                                <select
                                    value={expenseForm.data.payment_method}
                                    disabled={isCashOnlyMode}
                                    onChange={(e) => expenseForm.setData('payment_method', e.target.value)}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white disabled:opacity-60"
                                >
                                    {paymentMethodKeys.map((key) => (
                                        <option key={key} value={key}>
                                            {paymentMethods[key].icon} {t(paymentMethods[key].label)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Fournisseur / Laboratoire')}
                                </label>
                                <input
                                    type="text"
                                    value={expenseForm.data.supplier_name}
                                    onChange={(e) => expenseForm.setData('supplier_name', e.target.value)}
                                    placeholder={t('Ex: Labo Atlas Prothèse')}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Référence Facture / N° Chèque')}
                                </label>
                                <input
                                    type="text"
                                    value={expenseForm.data.reference}
                                    onChange={(e) => expenseForm.setData('reference', e.target.value)}
                                    placeholder="FAC-2026-042"
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {t('Justificatif (Image JPG/PNG/WEBP ou PDF)')}
                            </label>
                            <input
                                type="file"
                                accept="image/*,.pdf"
                                onChange={(e) => expenseForm.setData('receipt', e.target.files[0] || null)}
                                className="w-full text-xs text-slate-500 file:me-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#0f4c5c]/10 dark:file:bg-[#2a9d8f]/20 file:text-[#0f4c5c] dark:file:text-[#2a9d8f]"
                            />
                            {expenseForm.errors.receipt && (
                                <p className="text-rose-500 text-[11px] mt-1">{expenseForm.errors.receipt}</p>
                            )}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {t('Notes')}
                            </label>
                            <textarea
                                rows="2"
                                value={expenseForm.data.notes}
                                onChange={(e) => expenseForm.setData('notes', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                placeholder={t('Précisions complémentaires...')}
                            />
                        </div>
                    </div>

                    <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setShowExpenseModal(false)}
                            className="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300"
                        >
                            {t('Annuler')}
                        </button>
                        <button
                            type="submit"
                            disabled={expenseForm.processing}
                            className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] text-white text-xs font-bold shadow-md transition"
                        >
                            {expenseForm.processing ? t('Enregistrement...') : t('Enregistrer la dépense')}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* MODALE APERÇU JUSTIFICATIF */}
            {previewExpense && (
                <Modal show={Boolean(previewExpense)} onClose={() => setPreviewExpense(null)} maxWidth="3xl">
                    <div className="p-5 bg-white dark:bg-slate-900 rounded-3xl">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                            <div>
                                <h3 className="font-black text-sm text-slate-900 dark:text-white">
                                    {previewExpense.title}
                                </h3>
                                <p className="text-xs text-slate-400">
                                    {formatDate(previewExpense.expense_date)} • {formatNumber(previewExpense.amount)} {t('DH')}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setPreviewExpense(null)}
                                className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            >
                                ✕
                            </button>
                        </div>

                        <div className="mt-4 bg-slate-100 dark:bg-slate-950 rounded-2xl p-2 flex items-center justify-center min-h-[380px]">
                            {previewExpense.receipt_is_pdf ? (
                                <iframe
                                    src={previewExpense.receipt_url}
                                    title={previewExpense.title}
                                    className="w-full h-[460px] rounded-xl border-0"
                                />
                            ) : (
                                <img
                                    src={previewExpense.receipt_url}
                                    alt={previewExpense.title}
                                    className="max-w-full max-h-[65vh] object-contain rounded-xl"
                                />
                            )}
                        </div>

                        <div className="mt-4 flex justify-end">
                            <a
                                href={previewExpense.receipt_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="px-4 py-2 rounded-xl bg-[#0f4c5c] text-white text-xs font-bold"
                            >
                                {t('Ouvrir dans un nouvel onglet')} ↗
                            </a>
                        </div>
                    </div>
                </Modal>
            )}

            {/* MODALE ENCAISSEMENT RAPIDE RELIQUAT PATIENT */}
            {payingPatient && (
                <QuickPatientPaymentModal
                    show={Boolean(payingPatient)}
                    onClose={() => setPayingPatient(null)}
                    patient={payingPatient}
                />
            )}
        </AuthenticatedLayout>
    );
}
