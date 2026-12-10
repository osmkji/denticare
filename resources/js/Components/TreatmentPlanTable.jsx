import { useState } from 'react';
import { router } from '@inertiajs/react';
import { ACT_CONFIG } from './Odontogram';
import useTranslation from '@/Hooks/useTranslation';

export default function TreatmentPlanTable({ acts = [], patient, user }) {
    const { t, formatDate, formatNumber } = useTranslation();
    const [filter, setFilter] = useState('all'); // 'all', 'planned', 'completed'

    const plannedActs = acts.filter((act) => act.status === 'planned');
    const completedActs = acts.filter((act) => act.status === 'completed');

    const totalPlannedAmount = plannedActs.reduce((acc, act) => acc + Number(act.price || 0), 0);
    const totalCompletedAmount = completedActs.reduce((acc, act) => acc + Number(act.price || 0), 0);

    const filteredActs = acts.filter((act) => {
        if (filter === 'planned') return act.status === 'planned';
        if (filter === 'completed') return act.status === 'completed';
        return true;
    });

    const handleToggleStatus = (act) => {
        if (!user.is_dentist && act.status === 'completed') {
            alert(t("Interdiction : Seul le chirurgien-dentiste peut modifier un acte clinique déjà validé et réalisé."));
            return;
        }

        router.patch(route('dental-acts.status', act.id), {}, {
            preserveScroll: true,
        });
    };

    const handleDelete = (act) => {
        if (!user.is_dentist) {
            alert(t("Interdiction : Seul le chirurgien-dentiste peut supprimer un acte du dossier clinique."));
            return;
        }

        if (confirm(t("Confirmez-vous la suppression de l'acte « :description » ?", { description: act.description }))) {
            router.delete(route('dental-acts.destroy', act.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm p-6 transition-colors duration-200">
            {/* Header du Tableau & Résumé Financier du Plan de Traitement */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 className="text-base font-black text-[#0f4c5c] dark:text-cyan-300">
                        {t('Historique des Séances & Plan de Traitement')}
                    </h2>
                    <p className="text-xs text-slate-400 dark:text-slate-500">
                        {t('Suivi chronologique des actes prévus, diagnostics au fauteuil et soins réalisés.')}
                    </p>
                </div>

                {/* Synthèse Devis / Réalisé (DH) */}
                <div className="flex items-center gap-3">
                    <div className="px-3.5 py-2 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-end">
                        <span className="block text-[10px] font-black uppercase text-amber-800 dark:text-amber-300">
                            {t('Plan de Traitement (À faire)')}
                        </span>
                        <span className="text-sm font-black text-amber-900 dark:text-amber-200 font-mono">
                            {formatNumber(totalPlannedAmount)} {t('DH')}
                        </span>
                    </div>

                    <div className="px-3.5 py-2 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 text-end">
                        <span className="block text-[10px] font-black uppercase text-emerald-800 dark:text-emerald-300">
                            {t('Soins Réalisés')}
                        </span>
                        <span className="text-sm font-black text-emerald-900 dark:text-emerald-200 font-mono">
                            {formatNumber(totalCompletedAmount)} {t('DH')}
                        </span>
                    </div>
                </div>
            </div>

            {/* Onglets Filtres (Tous, À faire, Réalisé) */}
            <div className="my-4 flex items-center justify-between gap-2 flex-wrap">
                <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-2xl">
                    <button
                        type="button"
                        onClick={() => setFilter('all')}
                        className={`px-3 py-1.5 rounded-xl text-xs font-bold transition ${
                            filter === 'all'
                                ? 'bg-white dark:bg-slate-700 text-[#0f4c5c] dark:text-cyan-300 shadow-xs'
                                : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                        }`}
                    >
                        {t('Tous les actes')} ({acts.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setFilter('planned')}
                        className={`px-3 py-1.5 rounded-xl text-xs font-bold transition ${
                            filter === 'planned'
                                ? 'bg-white dark:bg-slate-700 text-amber-800 dark:text-amber-300 shadow-xs'
                                : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                        }`}
                    >
                        {t('À faire')} ({plannedActs.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setFilter('completed')}
                        className={`px-3 py-1.5 rounded-xl text-xs font-bold transition ${
                            filter === 'completed'
                                ? 'bg-white dark:bg-slate-700 text-emerald-800 dark:text-emerald-300 shadow-xs'
                                : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                        }`}
                    >
                        {t('Réalisés')} ({completedActs.length})
                    </button>
                </div>

                <span className="text-xs text-slate-400 dark:text-slate-500 font-medium">
                    {filteredActs.length} {filteredActs.length > 1 ? t('actes affichés') : t('acte affiché')}
                </span>
            </div>

            {/* Tableau des Actes Cliniques */}
            <div className="overflow-x-auto">
                <table className="w-full text-start text-xs">
                    <thead>
                        <tr className="border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400 dark:text-slate-500 tracking-wider">
                            <th className="py-3 px-3">{t('Date')}</th>
                            <th className="py-3 px-3">{t('Dent N°')}</th>
                            <th className="py-3 px-3">{t('Acte / Diagnostic')}</th>
                            <th className="py-3 px-3">{t('Notes Cliniques')}</th>
                            <th className="py-3 px-3">{t('Praticien')}</th>
                            <th className="py-3 px-3 text-end">{t('Tarif (DH)')}</th>
                            <th className="py-3 px-3 text-center">{t('Statut')}</th>
                            <th className="py-3 px-3 text-end">{t('Action rapide')}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                        {filteredActs.length === 0 ? (
                            <tr>
                                <td colSpan="8" className="py-8 text-center text-slate-400 dark:text-slate-500 font-medium">
                                    {t("Aucun acte enregistré pour ce filtre. Cliquez sur une dent de l'odontogramme pour ajouter un acte.")}
                                </td>
                            </tr>
                        ) : (
                            filteredActs.map((act) => {
                                const actConfig = ACT_CONFIG[act.act_type] || ACT_CONFIG.healthy;
                                const isCompleted = act.status === 'completed';
                                const canEditStatus = user.is_dentist || !isCompleted;

                                return (
                                    <tr key={act.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                        {/* Date */}
                                        <td className="py-3.5 px-3 text-slate-600 dark:text-slate-400 font-medium whitespace-nowrap">
                                            {formatDate(act.performed_at || act.created_at)}
                                        </td>

                                        {/* Dent */}
                                        <td className="py-3.5 px-3 whitespace-nowrap">
                                            {act.tooth_number ? (
                                                <span className="font-mono font-black text-slate-900 dark:text-white bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700">
                                                    #{act.tooth_number}
                                                </span>
                                            ) : (
                                                <span className="text-slate-400 dark:text-slate-500 font-semibold italic text-[11px]">
                                                    {t('Général')}
                                                </span>
                                            )}
                                        </td>

                                        {/* Type & Libellé */}
                                        <td className="py-3.5 px-3">
                                            <div className="flex items-center gap-2">
                                                <span
                                                    className="w-2.5 h-2.5 rounded-full shrink-0 shadow-xs"
                                                    style={{ backgroundColor: actConfig.color }}
                                                    title={t(actConfig.label)}
                                                />
                                                <span className="font-black text-slate-900 dark:text-white">
                                                    {act.description}
                                                </span>
                                            </div>
                                            <span className="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mt-0.5">
                                                {t(actConfig.label)}
                                            </span>
                                        </td>

                                        {/* Notes Cliniques */}
                                        <td className="py-3.5 px-3 text-slate-500 dark:text-slate-400 max-w-xs truncate">
                                            {act.clinical_notes || <span className="text-slate-300 dark:text-slate-600 italic">—</span>}
                                        </td>

                                        {/* Praticien */}
                                        <td className="py-3.5 px-3 text-slate-700 dark:text-slate-300 font-semibold whitespace-nowrap">
                                            {act.dentist ? act.dentist.name : t('Dr. Cabinet')}
                                        </td>

                                        {/* Tarif en DH */}
                                        <td className="py-3.5 px-3 text-end font-mono font-black text-slate-900 dark:text-white whitespace-nowrap">
                                            {formatNumber(act.price)} {t('DH')}
                                        </td>

                                        {/* Statut Badge */}
                                        <td className="py-3.5 px-3 text-center whitespace-nowrap">
                                            <span
                                                className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider ${
                                                    isCompleted
                                                        ? 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800'
                                                        : 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                                                }`}
                                            >
                                                <span className={`w-1.5 h-1.5 rounded-full ${isCompleted ? 'bg-emerald-600' : 'bg-amber-500'}`} />
                                                {isCompleted ? t('Réalisé') : t('À faire')}
                                            </span>
                                        </td>

                                        {/* Action rapide en 1 clic */}
                                        <td className="py-3.5 px-3 text-end whitespace-nowrap">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {canEditStatus ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => handleToggleStatus(act)}
                                                        className={`px-3 py-1.5 rounded-xl font-black text-[11px] transition shadow-xs flex items-center gap-1 ${
                                                            isCompleted
                                                                ? 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300'
                                                                : 'bg-[#2a9d8f] hover:bg-[#2a9d8f]/90 text-white shadow-[#2a9d8f]/20'
                                                        }`}
                                                        title={
                                                            isCompleted
                                                                ? t("Remettre l'acte en À faire")
                                                                : t("Passer l'acte en 1 clic à Réalisé")
                                                        }
                                                    >
                                                        {isCompleted ? (
                                                            <span>↩ {t('Remettre À faire')}</span>
                                                        ) : (
                                                            <span>✓ {t('Passer à Réalisé')}</span>
                                                        )}
                                                    </button>
                                                ) : (
                                                    <span
                                                        className="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-[10px] font-bold cursor-not-allowed"
                                                        title={t('Action réservée au chirurgien-dentiste pour un acte réalisé')}
                                                    >
                                                        🔒 {t('Validé')}
                                                    </span>
                                                )}

                                                {user.is_dentist && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDelete(act)}
                                                        className="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 flex items-center justify-center transition"
                                                        title={t("Supprimer définitivement l'acte")}
                                                    >
                                                        ✕
                                                    </button>
                                                )}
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
    );
}

