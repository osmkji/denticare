import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import { Head, useForm, Link, router } from '@inertiajs/react';

export default function PaymentsIndex({
    auth,
    dayPayments = [],
    dayTotal = 0,
    breakdown = {},
    currentDate,
    allPayments = null,
    monthlyRevenue = null,
    canViewGlobal = false,
    patients = [],
}) {
    const user = auth.user;
    const [selectedDate, setSelectedDate] = useState(currentDate || new Date().toISOString().split('T')[0]);
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [activeTab, setActiveTab] = useState('journal'); // 'journal' (Caisse du jour), 'history' (Historique global)

    const { data, setData, post, processing, reset, errors } = useForm({
        patient_id: patients[0]?.id || '',
        amount: '400.00',
        payment_method: 'cash',
        paid_at: selectedDate,
        reference: '',
        notes: '',
    });

    const handleDateChange = (date) => {
        setSelectedDate(date);
        router.get(route('payments.index'), { date }, { preserveState: true });
    };

    const handleCreatePayment = (e) => {
        e.preventDefault();
        post(route('payments.store'), {
            onSuccess: () => {
                setShowCreateModal(false);
                reset();
            },
        });
    };

    const methodIcons = {
        cash: '💵',
        card: '💳',
        check: '🏦',
        transfer: '🌐',
    };

    const methodLabels = {
        cash: 'Espèces au comptoir',
        card: 'TPE / Carte bancaire',
        check: 'Chèque bancaire',
        transfer: 'Virement bancaire',
    };

    return (
        <AuthenticatedLayout>
            <Head title="Journal de Caisse & Règlements - DentiCare" />

            {/* Header */}
            <div className="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div className="flex items-center gap-2">
                        <span className="text-[11px] font-black uppercase tracking-wider text-[#2a9d8f] bg-[#2a9d8f]/10 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20">
                            Trésorerie & Encaissements
                        </span>
                        <span className="text-xs text-slate-400">•</span>
                        <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">Cabinet DentiCare</span>
                    </div>
                    <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-white mt-1">
                        Journal de Caisse du Jour & Facturation
                    </h1>
                </div>

                <div className="flex items-center gap-3 flex-wrap">
                    <input
                        type="date"
                        value={selectedDate}
                        onChange={(e) => handleDateChange(e.target.value)}
                        className="text-xs font-bold rounded-xl border-slate-200 dark:border-slate-700 focus:border-[#2a9d8f] focus:ring-[#2a9d8f] py-2 px-3 bg-white dark:bg-slate-800 text-slate-800 dark:text-white shadow-xs"
                    />

                    <button
                        type="button"
                        onClick={() => setShowCreateModal(true)}
                        className="px-4 py-2.5 rounded-2xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                    >
                        <span>+ Nouvel Encaissement</span>
                    </button>
                </div>
            </div>

            {/* SYNTHÈSE DU JOURNAL DE CAISSE DU JOUR : 4 CARTES DE VENTILATION */}
            <div className="mb-6 space-y-4">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                            Clôture & Ventilation de Caisse du {new Date(selectedDate).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}
                        </h2>
                        <p className="text-xs text-slate-400">
                            Ventilation des recettes par mode de règlement pour la vérification du tiroir-caisse et du TPE.
                        </p>
                    </div>

                    <div className="text-right">
                        <span className="text-[10px] font-black uppercase tracking-wider text-slate-400 block">
                            Recette Totale du Jour :
                        </span>
                        <span className="text-2xl font-black text-[#0f4c5c] dark:text-[#2a9d8f] font-mono">
                            {Number(dayTotal).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                        </span>
                    </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    {/* 1. ESPÈCES */}
                    <div className="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex flex-col justify-between">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-black uppercase text-amber-900 dark:text-amber-200 tracking-wider flex items-center gap-1.5">
                                <span>💵</span>
                                <span>Espèces (Liquide)</span>
                            </span>
                            <span className="text-[11px] font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-900/50 px-2 py-0.5 rounded-full">
                                {breakdown.cash?.count || 0} règlement(s)
                            </span>
                        </div>
                        <div className="mt-3">
                            <span className="text-2xl font-black text-amber-950 dark:text-amber-100 font-mono">
                                {Number(breakdown.cash?.amount || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </span>
                            <span className="block text-[10px] text-amber-800 dark:text-amber-300/80 mt-0.5 font-medium">Tiroir-caisse physique</span>
                        </div>
                    </div>

                    {/* 2. TPE / CARTE BANCAIRE */}
                    <div className="p-4 rounded-2xl bg-blue-50/80 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/60 flex flex-col justify-between">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-black uppercase text-blue-900 dark:text-blue-200 tracking-wider flex items-center gap-1.5">
                                <span>💳</span>
                                <span>Carte Bancaire (TPE)</span>
                            </span>
                            <span className="text-[11px] font-bold text-blue-700 dark:text-blue-300 bg-blue-100 dark:bg-blue-900/50 px-2 py-0.5 rounded-full">
                                {breakdown.card?.count || 0} télécollecte(s)
                            </span>
                        </div>
                        <div className="mt-3">
                            <span className="text-2xl font-black text-blue-950 dark:text-blue-100 font-mono">
                                {Number(breakdown.card?.amount || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </span>
                            <span className="block text-[10px] text-blue-800 dark:text-blue-300/80 mt-0.5 font-medium">Ticket récapitulatif TPE</span>
                        </div>
                    </div>

                    {/* 3. CHÈQUES BANCAIRES */}
                    <div className="p-4 rounded-2xl bg-purple-50/80 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800/60 flex flex-col justify-between">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-black uppercase text-purple-900 dark:text-purple-200 tracking-wider flex items-center gap-1.5">
                                <span>🏦</span>
                                <span>Chèques Bancaires</span>
                            </span>
                            <span className="text-[11px] font-bold text-purple-700 dark:text-purple-300 bg-purple-100 dark:bg-purple-900/50 px-2 py-0.5 rounded-full">
                                {breakdown.check?.count || 0} chèque(s)
                            </span>
                        </div>
                        <div className="mt-3">
                            <span className="text-2xl font-black text-purple-950 dark:text-purple-100 font-mono">
                                {Number(breakdown.check?.amount || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </span>
                            <span className="block text-[10px] text-purple-800 dark:text-purple-300/80 mt-0.5 font-medium">Remise en banque à préparer</span>
                        </div>
                    </div>

                    {/* 4. VIREMENTS BANCAIRES */}
                    <div className="p-4 rounded-2xl bg-teal-50/80 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800/60 flex flex-col justify-between">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-black uppercase text-teal-900 dark:text-teal-200 tracking-wider flex items-center gap-1.5">
                                <span>🌐</span>
                                <span>Virements Bancaires</span>
                            </span>
                            <span className="text-[11px] font-bold text-teal-700 dark:text-teal-300 bg-teal-100 dark:bg-teal-900/50 px-2 py-0.5 rounded-full">
                                {breakdown.transfer?.count || 0} virement(s)
                            </span>
                        </div>
                        <div className="mt-3">
                            <span className="text-2xl font-black text-teal-950 dark:text-teal-100 font-mono">
                                {Number(breakdown.transfer?.amount || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </span>
                            <span className="block text-[10px] text-teal-800 dark:text-teal-300/80 mt-0.5 font-medium">Relevé bancaire pro</span>
                        </div>
                    </div>
                </div>
            </div>

            {/* RBAC BANDEAU CHIFFRE D'AFFAIRES GLOBAL (RÉSERVÉ AU DENTISTE) */}
            {canViewGlobal && monthlyRevenue !== null && (
                <div className="mb-6 p-5 rounded-3xl bg-slate-900 dark:bg-slate-900/90 border border-slate-800 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-2xl bg-white/10 text-white flex items-center justify-center font-black text-lg">
                            📊
                        </div>
                        <div>
                            <span className="text-[10px] font-black uppercase tracking-wider text-slate-400">
                                Statistiques Financières • Espace Chirurgien-Dentiste
                            </span>
                            <h3 className="text-sm font-bold text-white">
                                Chiffre d'Affaires Global Encaissé ce Mois
                            </h3>
                        </div>
                    </div>

                    <div className="text-right">
                        <span className="text-2xl font-black text-emerald-400 font-mono">
                            {Number(monthlyRevenue).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                        </span>
                        <span className="block text-[10px] text-slate-400">
                            Total du mois en cours
                        </span>
                    </div>
                </div>
            )}

            {/* TABLEAU DES ENCAISSEMENTS DU JOUR */}
            <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden mb-6">
                <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                            Détail des Encaissements du Jour ({dayPayments.length})
                        </h2>
                        <p className="text-xs text-slate-400">
                            Reçus de paiement certifiés et traçabilité de caisse.
                        </p>
                    </div>

                    <div className="text-xs text-slate-500 dark:text-slate-400 font-bold">
                        Total : <span className="font-mono text-[#0f4c5c] dark:text-[#2a9d8f] font-black">{Number(dayTotal).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH</span>
                    </div>
                </div>

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-xs">
                        <thead>
                            <tr className="border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400 tracking-wider">
                                <th className="py-3 px-4">Heure</th>
                                <th className="py-3 px-4">Patient</th>
                                <th className="py-3 px-4">Mode de règlement</th>
                                <th className="py-3 px-4">Référence / Chèque</th>
                                <th className="py-3 px-4">Encaissé par</th>
                                <th className="py-3 px-4 text-right">Montant (DH)</th>
                                <th className="py-3 px-4 text-right">Reçu de paiement</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                            {dayPayments.length === 0 ? (
                                <tr>
                                    <td colSpan="7" className="py-8 text-center text-slate-400 font-medium">
                                        Aucun encaissement enregistré sur cette journée.
                                    </td>
                                </tr>
                            ) : (
                                dayPayments.map((p) => (
                                    <tr key={p.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition">
                                        <td className="py-3.5 px-4 font-mono font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">
                                            {new Date(p.paid_at).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}
                                        </td>
                                        <td className="py-3.5 px-4 whitespace-nowrap">
                                            <Link
                                                href={route('patients.show', p.patient.id)}
                                                className="font-extrabold text-slate-900 dark:text-white hover:text-[#0f4c5c] dark:hover:text-[#2a9d8f]"
                                            >
                                                {p.patient.first_name} {p.patient.last_name}
                                            </Link>
                                            {p.patient.cin && (
                                                <span className="text-[10px] text-slate-400 font-mono ml-1.5">
                                                    (CIN : {p.patient.cin})
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-3.5 px-4 whitespace-nowrap">
                                            <span className="inline-flex items-center gap-1.5 font-bold text-slate-800 dark:text-slate-200">
                                                <span>{methodIcons[p.payment_method] || '💳'}</span>
                                                <span>{methodLabels[p.payment_method] || p.payment_method}</span>
                                            </span>
                                        </td>
                                        <td className="py-3.5 px-4 text-slate-500 dark:text-slate-400 font-mono">
                                            {p.reference || <span className="text-slate-300 dark:text-slate-600 italic">—</span>}
                                        </td>
                                        <td className="py-3.5 px-4 text-slate-600 dark:text-slate-400 font-medium whitespace-nowrap">
                                            {p.recorded_by?.name || 'Accueil'}
                                        </td>
                                        <td className="py-3.5 px-4 text-right font-mono font-black text-emerald-700 dark:text-emerald-400 text-sm whitespace-nowrap">
                                            {Number(p.amount).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                                        </td>
                                        <td className="py-3.5 px-4 text-right whitespace-nowrap">
                                            <a
                                                href={route('pdf.receipt', p.id)}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-[#0f4c5c] dark:hover:bg-[#146c82] text-slate-700 dark:text-slate-200 hover:text-white dark:hover:text-white font-bold text-[11px] transition"
                                                title="Télécharger / Imprimer le reçu officiel format A5"
                                            >
                                                <span>🖨️</span>
                                                <span>Reçu PDF</span>
                                            </a>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {/* MODALE D'ENCAISSEMENT RAPIDE */}
            <Modal show={showCreateModal} onClose={() => setShowCreateModal(false)} maxWidth="md">
                <form onSubmit={handleCreatePayment} className="p-6 bg-white dark:bg-slate-900 rounded-3xl">
                    <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div className="flex items-center gap-2">
                            <span className="text-xl">💰</span>
                            <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                Encaisser un Règlement
                            </h2>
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
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Patient *
                            </label>
                            <select
                                required
                                value={data.patient_id}
                                onChange={(e) => setData('patient_id', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            >
                                <option value="">-- Sélectionner un patient --</option>
                                {patients.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.first_name} {p.last_name} {p.cin ? `(CIN: ${p.cin})` : ''}
                                    </option>
                                ))}
                            </select>
                            {errors.patient_id && <p className="text-red-500 text-[11px] mt-1">{errors.patient_id}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Montant encaissé (DH) *
                            </label>
                            <div className="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    required
                                    value={data.amount}
                                    onChange={(e) => setData('amount', e.target.value)}
                                    className="w-full text-sm font-bold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f] pr-12"
                                />
                                <span className="absolute right-3 top-2.5 text-xs font-bold text-slate-400">
                                    DH
                                </span>
                            </div>
                            {errors.amount && <p className="text-red-500 text-[11px] mt-1">{errors.amount}</p>}
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Mode de règlement *
                            </label>
                            <div className="grid grid-cols-2 gap-2">
                                {[
                                    { id: 'cash', label: '💵 Espèces' },
                                    { id: 'card', label: '💳 Carte / TPE' },
                                    { id: 'check', label: '🏦 Chèque' },
                                    { id: 'transfer', label: '🌐 Virement' },
                                ].map((m) => (
                                    <button
                                        key={m.id}
                                        type="button"
                                        onClick={() => setData('payment_method', m.id)}
                                        className={`py-2 px-3 rounded-xl text-xs font-bold border transition text-left ${
                                            data.payment_method === m.id
                                                ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white border-[#0f4c5c] dark:border-[#146c82] shadow-xs'
                                                : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700'
                                        }`}
                                    >
                                        {m.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                N° Référence / Chèque (Optionnel)
                            </label>
                            <input
                                type="text"
                                value={data.reference}
                                onChange={(e) => setData('reference', e.target.value)}
                                placeholder="Ex: CHQ-889922 ou Ticket TPE"
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Notes d'encaissement
                            </label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder="Ex: Acompte sur prothèse ou solde consultation"
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>
                    </div>

                    <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setShowCreateModal(false)}
                            className="px-4 py-2 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition"
                        >
                            {processing ? 'Enregistrement...' : 'Encaisser & Clôturer'}
                        </button>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
