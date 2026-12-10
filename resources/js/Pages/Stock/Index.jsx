import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import UpgradeModal from '@/Components/UpgradeModal';
import useTranslation from '@/Hooks/useTranslation';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function StockIndex({
    auth,
    planLocked = false,
    kpis = null,
    items = [],
    movements = [],
    categories = {},
    units = {},
    movementTypes = {},
    expensePaymentMethods = {},
    canLinkExpense = false,
    filters = {},
}) {
    const { t, formatDate, formatNumber } = useTranslation();
    const cabinet = auth.cabinet;

    const [activeTab, setActiveTab] = useState('items');
    const [showUpgradeModal, setShowUpgradeModal] = useState(planLocked);
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [movementTarget, setMovementTarget] = useState(null);

    const [search, setSearch] = useState(filters.search || '');
    const [categoryFilter, setCategoryFilter] = useState(filters.category || 'all');
    const [alertFilter, setAlertFilter] = useState(filters.alert || 'all');

    const createForm = useForm({
        name: '',
        sku: '',
        category: 'hygiene_sterilisation',
        quantity: 10,
        min_threshold: 5,
        unit: 'boite',
        unit_price: '',
        expiry_date: '',
        supplier_name: '',
    });

    const movementForm = useForm({
        type: 'in',
        quantity: 1,
        reason: '',
        unit_price: '',
        total_cost: '',
        add_to_expenses: Boolean(canLinkExpense),
        expense_payment_method: 'especes',
        expense_date: new Date().toISOString().split('T')[0],
    });

    const categoryKeys = Object.keys(categories || {});
    const unitKeys = Object.keys(units || {});
    const expenseMethodKeys = Object.keys(expensePaymentMethods || {});

    const applyFilters = (overrides = {}) => {
        router.get(
            route('stock.index'),
            {
                search,
                category: categoryFilter,
                alert: alertFilter,
                ...overrides,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilters({ search });
    };

    const handleCreateSubmit = (e) => {
        e.preventDefault();
        createForm.post(route('stock.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setShowCreateModal(false);
                createForm.reset();
            },
        });
    };

    const handleQuickOut = (item) => {
        if (item.quantity <= 0) return;
        router.post(
            route('stock.movement', item.id),
            {
                type: 'out',
                quantity: 1,
                reason: t('Sortie rapide -1'),
            },
            { preserveScroll: true }
        );
    };

    const computeTotalCost = (qty, price) => {
        const q = Number(qty || 0);
        const p = Number(price || 0);
        if (q > 0 && p > 0) {
            return (q * p).toFixed(2);
        }
        return '';
    };

    const handleMovementNumericChange = (field, value) => {
        movementForm.setData((prev) => {
            const nextQty = field === 'quantity' ? value : prev.quantity;
            const nextPrice = field === 'unit_price' ? value : prev.unit_price;
            return {
                ...prev,
                [field]: value,
                total_cost: prev.type === 'in' ? computeTotalCost(nextQty, nextPrice) : prev.total_cost,
            };
        });
    };

    const openMovementModal = (item, type = 'in') => {
        const defaultQty = type === 'in' ? 5 : 1;
        const defaultPrice = item.unit_price ?? '';
        setMovementTarget(item);
        movementForm.reset();
        movementForm.clearErrors();
        movementForm.setData({
            type,
            quantity: defaultQty,
            reason: '',
            unit_price: defaultPrice,
            total_cost: type === 'in' ? computeTotalCost(defaultQty, defaultPrice) : '',
            add_to_expenses: type === 'in' && Boolean(canLinkExpense),
            expense_payment_method: expenseMethodKeys[0] || 'especes',
            expense_date: new Date().toISOString().split('T')[0],
        });
    };

    const handleMovementSubmit = (e) => {
        e.preventDefault();
        if (!movementTarget) return;

        movementForm.post(route('stock.movement', movementTarget.id), {
            preserveScroll: true,
            onSuccess: () => {
                setMovementTarget(null);
                movementForm.reset();
            },
        });
    };

    const handleDeleteItem = (item) => {
        if (confirm(t('Confirmez-vous la suppression du produit « :name » ?', { name: item.name }))) {
            router.delete(route('stock.destroy', item.id), {
                preserveScroll: true,
            });
        }
    };

    const handleSeedDefaults = () => {
        router.post(route('stock.seed-defaults'), {}, { preserveScroll: true });
    };

    const estimatedExpenseTotal =
        movementForm.data.type === 'in'
            ? (
                movementForm.data.total_cost !== '' && movementForm.data.total_cost !== null
                    ? Number(movementForm.data.total_cost || 0)
                    : Number(movementForm.data.quantity || 0) * Number(movementForm.data.unit_price || 0)
            ).toFixed(2)
            : '0.00';

    return (
        <AuthenticatedLayout>
            <Head title={t('Gestion de Stock Dentaire - DentiCare')} />

            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={{
                    title: t('Débloquez la Gestion de Stock Dentaire'),
                    message: t('Le suivi des consommables, les alertes de stock bas, les dates de péremption et le lien automatique avec la comptabilité sont inclus dans DentiCare Pro et Clinic.'),
                }}
            />

            {/* Header */}
            <div className="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <div className="flex items-center gap-2">
                        <span className="text-[11px] font-black uppercase tracking-wider text-[#2a9d8f] bg-[#2a9d8f]/10 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20">
                            {t('Inventaire & Consommables')}
                        </span>
                        <span className="text-xs text-slate-400">•</span>
                        <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">
                            {cabinet?.name || 'DentiCare'}
                        </span>
                    </div>
                    <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-white mt-1">
                        {t('Gestion de Stock Dentaire')}
                    </h1>
                </div>

                {!planLocked && (
                    <div className="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            onClick={handleSeedDefaults}
                            className="px-3.5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition inline-flex items-center gap-1.5"
                        >
                            <span>🇲🇦</span>
                            <span>{t('Charger le kit dentaire Maroc')}</span>
                        </button>

                        <button
                            type="button"
                            onClick={() => setShowCreateModal(true)}
                            className="px-4 py-2.5 rounded-2xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-1.5"
                        >
                            <span>+</span>
                            <span>{t('Nouveau Produit')}</span>
                        </button>
                    </div>
                )}
            </div>

            {planLocked ? (
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-amber-200 dark:border-amber-800/60 shadow-sm p-8 sm:p-12 text-center max-w-3xl mx-auto">
                    <div className="w-16 h-16 rounded-3xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800 text-amber-600 flex items-center justify-center text-3xl mx-auto mb-4">
                        🔒
                    </div>
                    <span className="inline-block px-3 py-1 rounded-full text-xs font-black bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 mb-3">
                        {t('Module Pro & Clinic')}
                    </span>
                    <h2 className="text-xl font-black text-slate-900 dark:text-white">
                        {t('Gestion de Stock & Péremption DentiCare')}
                    </h2>
                    <p className="text-sm text-slate-600 dark:text-slate-400 mt-2 max-w-xl mx-auto leading-relaxed">
                        {t('Évitez les ruptures d’anesthésiques, gants ou composites : alertes de seuil automatique, suivi des dates de péremption, historique des sorties de l’équipe et ajout automatique aux dépenses comptables.')}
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
                    {/* 4 Cartes KPI */}
                    {kpis && (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                            <div
                                onClick={() => {
                                    setAlertFilter('all');
                                    applyFilters({ alert: 'all' });
                                }}
                                className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm cursor-pointer hover:border-[#0f4c5c]/50 transition"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        {t('Total Articles')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-sm">
                                        📦
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-[#0f4c5c] dark:text-white mt-2 font-mono">
                                    {kpis.total_items}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {t('Références suivies au cabinet')}
                                </p>
                            </div>

                            <div
                                onClick={() => {
                                    setAlertFilter('low_stock');
                                    applyFilters({ alert: 'low_stock' });
                                }}
                                className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-amber-200/90 dark:border-amber-900/60 shadow-sm cursor-pointer hover:border-amber-400 transition"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-amber-700 dark:text-amber-400">
                                        {t('Alertes Stock Bas')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 flex items-center justify-center text-sm">
                                        🟠
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-amber-600 dark:text-amber-400 mt-2 font-mono">
                                    {kpis.low_stock_count}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {t('Sous le seuil minimum')}
                                </p>
                            </div>

                            <div
                                onClick={() => {
                                    setAlertFilter('expiry_alert');
                                    applyFilters({ alert: 'expiry_alert' });
                                }}
                                className="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-rose-200/90 dark:border-rose-900/60 shadow-sm cursor-pointer hover:border-rose-400 transition"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-rose-700 dark:text-rose-400">
                                        {t('Produits Périmés / Proches')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/60 flex items-center justify-center text-sm">
                                        🔴
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-rose-600 dark:text-rose-400 mt-2 font-mono">
                                    {kpis.expiring_alert_count}
                                </div>
                                <p className="text-[11px] text-slate-400 mt-1">
                                    {t(':expired périmé(s) • :soon < 30 jours', {
                                        expired: kpis.expired_count,
                                        soon: kpis.expiring_soon_count,
                                    })}
                                </p>
                            </div>

                            <div className="bg-gradient-to-br from-[#0f4c5c] to-[#146c82] text-white p-5 rounded-3xl shadow-md shadow-[#0f4c5c]/20">
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-black uppercase tracking-wider text-teal-100">
                                        {t('Valeur du Stock (DH)')}
                                    </span>
                                    <span className="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center text-sm">
                                        💰
                                    </span>
                                </div>
                                <div className="text-2xl font-black text-white mt-2 font-mono">
                                    {formatNumber(kpis.total_value)} {t('DH')}
                                </div>
                                <p className="text-[11px] text-teal-100/90 mt-1">
                                    {t('Valorisation selon prix unitaire')}
                                </p>
                            </div>
                        </div>
                    )}

                    {/* Onglets internes */}
                    <div className="flex items-center gap-2 mb-6 overflow-x-auto pb-1">
                        <button
                            type="button"
                            onClick={() => setActiveTab('items')}
                            className={`px-4 py-2.5 rounded-2xl text-xs font-bold whitespace-nowrap transition flex items-center gap-2 border ${
                                activeTab === 'items'
                                    ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white border-[#0f4c5c] dark:border-[#146c82] shadow-sm'
                                    : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'
                            }`}
                        >
                            <span>📦</span>
                            <span>{t('Inventaire des Produits')} ({items.length})</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => setActiveTab('movements')}
                            className={`px-4 py-2.5 rounded-2xl text-xs font-bold whitespace-nowrap transition flex items-center gap-2 border ${
                                activeTab === 'movements'
                                    ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white border-[#0f4c5c] dark:border-[#146c82] shadow-sm'
                                    : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'
                            }`}
                        >
                            <span>🔄</span>
                            <span>{t('Historique des Mouvements')} ({movements.length})</span>
                        </button>
                    </div>

                    {/* TAB 1 : INVENTAIRE */}
                    {activeTab === 'items' && (
                        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                            {/* Barre de filtres */}
                            <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <form onSubmit={handleSearchSubmit} className="flex flex-wrap items-center gap-2.5 flex-1">
                                    <input
                                        type="text"
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        placeholder={t('Rechercher produit, SKU ou fournisseur...')}
                                        className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white w-full sm:w-64"
                                    />

                                    <select
                                        value={categoryFilter}
                                        onChange={(e) => {
                                            setCategoryFilter(e.target.value);
                                            applyFilters({ category: e.target.value });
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
                                        value={alertFilter}
                                        onChange={(e) => {
                                            setAlertFilter(e.target.value);
                                            applyFilters({ alert: e.target.value });
                                        }}
                                        className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    >
                                        <option value="all">{t('Tous les états')}</option>
                                        <option value="low_stock">🟠 {t('En alerte stock bas')}</option>
                                        <option value="expiry_alert">🔴 {t('Périmés ou expire bientôt (<30j)')}</option>
                                        <option value="expiring_soon">⏳ {t('Expire dans moins de 30 jours')}</option>
                                        <option value="expired">⛔ {t('Déjà périmés')}</option>
                                    </select>

                                    <button
                                        type="submit"
                                        className="px-3.5 py-2 rounded-xl bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold"
                                    >
                                        {t('Filtrer')}
                                    </button>
                                </form>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-start text-xs">
                                    <thead>
                                        <tr className="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400">
                                            <th className="py-3 px-4">{t('Produit & Fournisseur')}</th>
                                            <th className="py-3 px-4">{t('Catégorie')}</th>
                                            <th className="py-3 px-4 text-center">{t('Quantité')}</th>
                                            <th className="py-3 px-4 text-end">{t('Prix Unitaire')}</th>
                                            <th className="py-3 px-4">{t('Péremption')}</th>
                                            <th className="py-3 px-4">{t('Statut')}</th>
                                            <th className="py-3 px-4 text-end">{t('Actions Rapides')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {items.length === 0 ? (
                                            <tr>
                                                <td colSpan="7" className="py-12 text-center text-slate-400">
                                                    <div className="mb-3">{t('Aucun produit trouvé dans cet inventaire.')}</div>
                                                    <button
                                                        type="button"
                                                        onClick={handleSeedDefaults}
                                                        className="px-4 py-2 rounded-xl bg-[#2a9d8f] text-white font-bold text-xs"
                                                    >
                                                        🇲🇦 {t('Charger le kit dentaire Maroc')}
                                                    </button>
                                                </td>
                                            </tr>
                                        ) : (
                                            items.map((item) => {
                                                const cat = categories[item.category] || { label: item.category, icon: '📦', color: '#64748b' };
                                                const unitLabel = units[item.unit]?.label || item.unit;

                                                return (
                                                    <tr key={item.id} className="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                        <td className="py-3.5 px-4">
                                                            <div className="font-extrabold text-slate-900 dark:text-white">
                                                                {item.name}
                                                            </div>
                                                            <div className="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                                                {item.sku && <span className="font-mono bg-slate-100 dark:bg-slate-800 px-1.5 py-0.2 rounded">{item.sku}</span>}
                                                                {item.supplier_name && <span>🏢 {item.supplier_name}</span>}
                                                            </div>
                                                        </td>
                                                        <td className="py-3.5 px-4 whitespace-nowrap">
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
                                                        <td className="py-3.5 px-4 text-center whitespace-nowrap">
                                                            <div className="font-mono font-black text-sm text-slate-900 dark:text-white">
                                                                {item.quantity} <span className="text-[11px] font-sans font-semibold text-slate-400">{t(unitLabel)}</span>
                                                            </div>
                                                            <div className="text-[10px] text-slate-400">
                                                                {t('Seuil')} : {item.min_threshold}
                                                            </div>
                                                        </td>
                                                        <td className="py-3.5 px-4 text-end font-mono font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                                            {item.unit_price !== null ? `${formatNumber(item.unit_price)} ${t('DH')}` : '—'}
                                                        </td>
                                                        <td className="py-3.5 px-4 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                                            {item.expiry_date ? formatDate(item.expiry_date) : '—'}
                                                        </td>
                                                        <td className="py-3.5 px-4 whitespace-nowrap">
                                                            <div className="flex flex-wrap items-center gap-1">
                                                                {item.is_expired && (
                                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                                                        ⛔ {t('Périmé')}
                                                                    </span>
                                                                )}
                                                                {!item.is_expired && item.is_expiring_soon && (
                                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                                                        ⏳ {t('Expire bientôt')}
                                                                    </span>
                                                                )}
                                                                {item.is_low_stock && (
                                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                                        ⚠️ {t('Stock bas')}
                                                                    </span>
                                                                )}
                                                                {!item.is_expired && !item.is_expiring_soon && !item.is_low_stock && (
                                                                    <span className="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                                        ✓ {t('En stock')}
                                                                    </span>
                                                                )}
                                                            </div>
                                                        </td>
                                                        <td className="py-3.5 px-4 text-end whitespace-nowrap">
                                                            <div className="flex items-center justify-end gap-1.5">
                                                                <button
                                                                    type="button"
                                                                    disabled={item.quantity < 1}
                                                                    onClick={() => handleQuickOut(item)}
                                                                    title={t('Sortie rapide -1')}
                                                                    className="px-2.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-500 hover:text-white text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-black text-xs transition disabled:opacity-40"
                                                                >
                                                                    -1
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openMovementModal(item, 'in')}
                                                                    className="px-2.5 py-1.5 rounded-xl bg-[#2a9d8f] hover:bg-[#238276] text-white font-bold text-xs transition"
                                                                >
                                                                    + {t('Entrée')}
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => openMovementModal(item, 'out')}
                                                                    title={t('Autre sortie / Perte')}
                                                                    className="px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold text-xs transition"
                                                                >
                                                                    ⚙️
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleDeleteItem(item)}
                                                                    title={t('Supprimer')}
                                                                    className="px-2 py-1.5 rounded-xl text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold text-xs transition"
                                                                >
                                                                    🗑️
                                                                </button>
                                                            </div>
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

                    {/* TAB 2 : HISTORIQUE DES MOUVEMENTS */}
                    {activeTab === 'movements' && (
                        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden">
                            <div className="p-5 border-b border-slate-100 dark:border-slate-800">
                                <h3 className="font-black text-base text-[#0f4c5c] dark:text-white">
                                    {t('Journal des Entrées, Sorties & Péremptions')}
                                </h3>
                                <p className="text-xs text-slate-400">
                                    {t('Traçabilité complète des mouvements effectués par le dentiste et les assistantes.')}
                                </p>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full text-start text-xs">
                                    <thead>
                                        <tr className="bg-slate-50/70 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400">
                                            <th className="py-3 px-4">{t('Date')}</th>
                                            <th className="py-3 px-4">{t('Produit')}</th>
                                            <th className="py-3 px-4">{t('Type')}</th>
                                            <th className="py-3 px-4 text-center">{t('Quantité')}</th>
                                            <th className="py-3 px-4">{t('Coût & Comptabilité')}</th>
                                            <th className="py-3 px-4">{t('Motif / Observation')}</th>
                                            <th className="py-3 px-4">{t('Effectué par')}</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {movements.length === 0 ? (
                                            <tr>
                                                <td colSpan="7" className="py-10 text-center text-slate-400">
                                                    {t('Aucun mouvement de stock enregistré pour le moment.')}
                                                </td>
                                            </tr>
                                        ) : (
                                            movements.map((mov) => {
                                                const typeMeta = movementTypes[mov.type] || { label: mov.type, icon: '📦' };
                                                const badgeStyle =
                                                    mov.type === 'in'
                                                        ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300'
                                                        : mov.type === 'expired'
                                                        ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300'
                                                        : 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300';

                                                return (
                                                    <tr key={mov.id} className="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                        <td className="py-3 px-4 whitespace-nowrap text-slate-500">
                                                            {formatDate(mov.created_at)}
                                                        </td>
                                                        <td className="py-3 px-4 font-bold text-slate-900 dark:text-white">
                                                            {mov.stock_item?.name || '—'}
                                                        </td>
                                                        <td className="py-3 px-4 whitespace-nowrap">
                                                            <span className={`px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase ${badgeStyle}`}>
                                                                {typeMeta.icon} {t(typeMeta.label)}
                                                            </span>
                                                        </td>
                                                        <td
                                                            className={`py-3 px-4 text-center font-mono font-black ${
                                                                mov.type === 'in'
                                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                                    : 'text-rose-600 dark:text-rose-400'
                                                            }`}
                                                        >
                                                            {mov.type === 'in' ? `+${mov.quantity}` : `-${mov.quantity}`}
                                                        </td>
                                                        <td className="py-3 px-4 whitespace-nowrap">
                                                            {mov.total_cost !== null && mov.total_cost !== undefined && Number(mov.total_cost) > 0 && (
                                                                <div className="font-mono font-bold text-slate-800 dark:text-slate-200">
                                                                    {formatNumber(mov.total_cost)} {t('DH')}
                                                                </div>
                                                            )}
                                                            {mov.expense ? (
                                                                canLinkExpense ? (
                                                                    <Link
                                                                        href={route('accounting.index', { tab: 'expenses' })}
                                                                        className="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 dark:bg-teal-950/60 text-[#0f4c5c] dark:text-teal-300 border border-teal-200 dark:border-teal-800 hover:bg-teal-100 dark:hover:bg-teal-900/70 transition"
                                                                        title={mov.expense.title}
                                                                    >
                                                                        💼 {t('Dépense')} #{mov.expense.id}
                                                                    </Link>
                                                                ) : (
                                                                    <span className="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                                                        💼 {t('Dépense')} #{mov.expense.id}
                                                                    </span>
                                                                )
                                                            ) : mov.type === 'in' && Number(mov.total_cost || 0) > 0 ? (
                                                                <span className="text-[10px] font-medium text-slate-400">
                                                                    {t('Non liée')}
                                                                </span>
                                                            ) : (
                                                                (!mov.total_cost || Number(mov.total_cost) <= 0) && (
                                                                    <span className="text-slate-300 dark:text-slate-600">—</span>
                                                                )
                                                            )}
                                                        </td>
                                                        <td className="py-3 px-4 text-slate-600 dark:text-slate-300">
                                                            {mov.reason || '—'}
                                                        </td>
                                                        <td className="py-3 px-4 font-semibold text-slate-700 dark:text-slate-300">
                                                            {mov.user?.name || '—'}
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
                </>
            )}

            {/* MODALE NOUVEAU PRODUIT */}
            <Modal show={showCreateModal} onClose={() => setShowCreateModal(false)} maxWidth="lg">
                <form onSubmit={handleCreateSubmit} className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl">
                    <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                {t('Ajouter un Produit au Stock')}
                            </h3>
                            <p className="text-xs text-slate-400">
                                {t('Référencer un consommable ou matériel dentaire avec alerte de seuil.')}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowCreateModal(false)}
                            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                        >
                            ✕
                        </button>
                    </div>

                    <div className="mt-5 space-y-4">
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Nom du produit')} *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={createForm.data.name}
                                    onChange={(e) => createForm.setData('name', e.target.value)}
                                    placeholder={t('Ex: Septanest 4%, Gants Nitrile M...')}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                                {createForm.errors.name && (
                                    <p className="text-rose-500 text-[11px] mt-1">{createForm.errors.name}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Référence / Code SKU')}
                                </label>
                                <input
                                    type="text"
                                    value={createForm.data.sku}
                                    onChange={(e) => createForm.setData('sku', e.target.value)}
                                    placeholder="ANS-001"
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Catégorie')} *
                                </label>
                                <select
                                    value={createForm.data.category}
                                    onChange={(e) => createForm.setData('category', e.target.value)}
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
                                    {t('Unité')} *
                                </label>
                                <select
                                    value={createForm.data.unit}
                                    onChange={(e) => createForm.setData('unit', e.target.value)}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                >
                                    {unitKeys.map((key) => (
                                        <option key={key} value={key}>
                                            {t(units[key].label)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Quantité initiale')} *
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    required
                                    value={createForm.data.quantity}
                                    onChange={(e) => createForm.setData('quantity', e.target.value)}
                                    className="w-full text-xs font-mono font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t("Seuil d'alerte bas")} *
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    required
                                    value={createForm.data.min_threshold}
                                    onChange={(e) => createForm.setData('min_threshold', e.target.value)}
                                    className="w-full text-xs font-mono font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t("Prix d'achat (DH)")}
                                </label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    value={createForm.data.unit_price}
                                    onChange={(e) => createForm.setData('unit_price', e.target.value)}
                                    className="w-full text-xs font-mono rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Date de péremption')}
                                </label>
                                <input
                                    type="date"
                                    value={createForm.data.expiry_date}
                                    onChange={(e) => createForm.setData('expiry_date', e.target.value)}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Fournisseur')}
                                </label>
                                <input
                                    type="text"
                                    value={createForm.data.supplier_name}
                                    onChange={(e) => createForm.setData('supplier_name', e.target.value)}
                                    placeholder={t('Ex: Dental Maroc, Sopro...')}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setShowCreateModal(false)}
                            className="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300"
                        >
                            {t('Annuler')}
                        </button>
                        <button
                            type="submit"
                            disabled={createForm.processing}
                            className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] text-white text-xs font-bold shadow-md transition"
                        >
                            {createForm.processing ? t('Enregistrement...') : t('Ajouter au stock')}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* MODALE MOUVEMENT DE STOCK (+ ENTRÉE / - SORTIE / PÉRIMÉ + LIEN COMPTABILITÉ) */}
            {movementTarget && (
                <Modal show={Boolean(movementTarget)} onClose={() => setMovementTarget(null)} maxWidth="md">
                    <form onSubmit={handleMovementSubmit} className="p-6 bg-white dark:bg-slate-900 rounded-3xl">
                        <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div>
                                <h3 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                    {movementTarget.name}
                                </h3>
                                <p className="text-xs text-slate-400">
                                    {t('Stock actuel : :qty', { qty: movementTarget.quantity })}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setMovementTarget(null)}
                                className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            >
                                ✕
                            </button>
                        </div>

                        <div className="mt-5 space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                    {t('Type de mouvement')} *
                                </label>
                                <div className="grid grid-cols-3 gap-2">
                                    {[
                                        { id: 'in', label: t('Entrée (+)'), cls: 'bg-emerald-600 text-white border-emerald-600' },
                                        { id: 'out', label: t('Sortie (-)'), cls: 'bg-amber-500 text-white border-amber-500' },
                                        { id: 'expired', label: t('Périmé'), cls: 'bg-rose-600 text-white border-rose-600' },
                                    ].map((opt) => (
                                        <button
                                            key={opt.id}
                                            type="button"
                                            onClick={() => {
                                                const nextType = opt.id;
                                                movementForm.setData((prev) => ({
                                                    ...prev,
                                                    type: nextType,
                                                    total_cost:
                                                        nextType === 'in'
                                                            ? prev.total_cost || computeTotalCost(prev.quantity, prev.unit_price)
                                                            : '',
                                                    add_to_expenses: nextType === 'in' ? Boolean(canLinkExpense) : false,
                                                }));
                                            }}
                                            className={`py-2 px-2.5 rounded-xl text-xs font-bold border transition ${
                                                movementForm.data.type === opt.id
                                                    ? opt.cls
                                                    : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                        {t('Quantité')} *
                                    </label>
                                    <input
                                        type="number"
                                        min="1"
                                        required
                                        value={movementForm.data.quantity}
                                        onChange={(e) => handleMovementNumericChange('quantity', e.target.value)}
                                        className="w-full text-sm font-black font-mono rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    {movementForm.errors.quantity && (
                                        <p className="text-rose-500 text-[11px] mt-1">{movementForm.errors.quantity}</p>
                                    )}
                                </div>

                                {movementForm.data.type === 'in' && (
                                    <div>
                                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                            {t("Prix unitaire d'achat (DH)")}
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            value={movementForm.data.unit_price}
                                            onChange={(e) => handleMovementNumericChange('unit_price', e.target.value)}
                                            className="w-full text-sm font-mono font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                        />
                                        {movementForm.errors.unit_price && (
                                            <p className="text-rose-500 text-[11px] mt-1">{movementForm.errors.unit_price}</p>
                                        )}
                                    </div>
                                )}
                            </div>

                            {movementForm.data.type === 'in' && (
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                        {t('Coût total (DH)')}
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={movementForm.data.total_cost}
                                        onChange={(e) => movementForm.setData('total_cost', e.target.value)}
                                        placeholder={estimatedExpenseTotal}
                                        className="w-full text-sm font-mono font-black rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                    />
                                    <p className="text-[11px] text-slate-400 mt-1">
                                        {t('Calculé automatiquement (Quantité × Prix unitaire), modifiable librement.')}
                                    </p>
                                    {movementForm.errors.total_cost && (
                                        <p className="text-rose-500 text-[11px] mt-1">{movementForm.errors.total_cost}</p>
                                    )}
                                </div>
                            )}

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Motif / Remarque')}
                                </label>
                                <input
                                    type="text"
                                    value={movementForm.data.reason}
                                    onChange={(e) => movementForm.setData('reason', e.target.value)}
                                    placeholder={t('Ex: Livraison fournisseur, Utilisation salle 1...')}
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                />
                            </div>

                            {/* Lien automatique avec la Comptabilité */}
                            {movementForm.data.type === 'in' && canLinkExpense && (
                                <div className="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-3">
                                    <label className="flex items-start gap-2.5 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={movementForm.data.add_to_expenses}
                                            onChange={(e) => movementForm.setData('add_to_expenses', e.target.checked)}
                                            className="mt-0.5 rounded border-slate-300 text-[#0f4c5c] focus:ring-[#2a9d8f]"
                                        />
                                        <span className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {t('Enregistrer automatiquement en Dépense (Comptabilité)')}
                                        </span>
                                    </label>

                                    {movementForm.data.add_to_expenses && (
                                        <div className="space-y-2.5 pt-2 border-t border-slate-200 dark:border-slate-700">
                                            <div className="flex items-center justify-between text-xs">
                                                <span className="text-slate-500 dark:text-slate-400">
                                                    {t('Montant enregistré en Fournitures :')}
                                                </span>
                                                <span className="font-mono font-black text-rose-600 dark:text-rose-400">
                                                    {formatNumber(estimatedExpenseTotal)} {t('DH')}
                                                </span>
                                            </div>
                                            <div className="grid grid-cols-2 gap-2">
                                                <select
                                                    value={movementForm.data.expense_payment_method}
                                                    onChange={(e) => movementForm.setData('expense_payment_method', e.target.value)}
                                                    className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                >
                                                    {expenseMethodKeys.map((key) => (
                                                        <option key={key} value={key}>
                                                            {expensePaymentMethods[key].icon} {t(expensePaymentMethods[key].label)}
                                                        </option>
                                                    ))}
                                                </select>
                                                <input
                                                    type="date"
                                                    value={movementForm.data.expense_date}
                                                    onChange={(e) => movementForm.setData('expense_date', e.target.value)}
                                                    className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setMovementTarget(null)}
                                className="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300"
                            >
                                {t('Annuler')}
                            </button>
                            <button
                                type="submit"
                                disabled={movementForm.processing}
                                className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] text-white text-xs font-bold shadow-md transition"
                            >
                                {movementForm.processing ? t('Validation...') : t('Valider le mouvement')}
                            </button>
                        </div>
                    </form>
                </Modal>
            )}
        </AuthenticatedLayout>
    );
}
