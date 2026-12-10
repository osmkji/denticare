import { router } from '@inertiajs/react';
import Modal from '@/Components/Modal';
import useTranslation from '@/Hooks/useTranslation';

export default function UpgradeModal({ show, onClose, data = null }) {
    const { t } = useTranslation();
    const handleUpgrade = (targetPlan = 'pro') => {
        router.post(route('subscription.change'), {
            plan: targetPlan,
        }, {
            onSuccess: () => {
                if (onClose) onClose();
            },
        });
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="2xl">
            <div className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-2xl relative overflow-hidden text-slate-900 dark:text-slate-100 border border-slate-200 dark:border-slate-800">
                {/* Decorative background glow */}
                <div className="absolute top-0 end-0 -mt-12 -me-12 w-48 h-48 bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/10 rounded-full blur-3xl pointer-events-none" />
                <div className="absolute bottom-0 start-0 -mb-12 -ms-12 w-48 h-48 bg-[#2a9d8f]/10 rounded-full blur-3xl pointer-events-none" />

                {/* Header */}
                <div className="flex items-start justify-between">
                    <div className="flex items-center gap-3">
                        <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#0f4c5c] to-[#2a9d8f] text-white flex items-center justify-center shadow-lg shadow-[#0f4c5c]/30">
                            <span className="text-xl">⭐</span>
                        </div>
                        <div>
                            <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                {t('Limite Forfait Gratuit')}
                            </span>
                            <h2 className="text-2xl font-black text-slate-900 dark:text-white mt-1">
                                {data?.title || t('Passer à DentiCare Pro')}
                            </h2>
                        </div>
                    </div>
                    <button
                        onClick={onClose}
                        className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    >
                        <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {/* Explanation */}
                <div className="mt-4 p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200 text-sm">
                    <p className="font-bold">
                        {data?.message || t('Vous avez atteint la limite de 50 patients du forfait DentiCare Gratuit.')}
                    </p>
                    <p className="text-amber-800 dark:text-amber-300 mt-1 text-xs">
                        {t('Pour créer de nouveaux dossiers patients, gérer les feuilles de soins CNSS / CNOPS et ajouter votre assistante, débloquez immédiatement la formule')} <strong>{t('DentiCare Pro (199 DH / mois)')}</strong>.
                    </p>
                </div>

                {/* Features comparison */}
                <div className="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    {/* Free Plan card */}
                    <div className="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/60 flex flex-col justify-between">
                        <div>
                            <div className="flex items-center justify-between">
                                <span className="font-extrabold text-slate-800 dark:text-slate-200 text-sm">{t('DentiCare Gratuit')}</span>
                                <span className="text-[11px] px-2 py-0.5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold">{t('Actuel')}</span>
                            </div>
                            <p className="text-2xl font-black text-slate-900 dark:text-white mt-2">
                                0 {t('DH')} <span className="text-xs font-normal text-slate-500 dark:text-slate-400">/ {t('mois')}</span>
                            </p>
                            <ul className="mt-4 space-y-2 text-xs text-slate-600 dark:text-slate-400">
                                <li className="flex items-center gap-2 text-rose-600 dark:text-rose-400 font-bold">
                                    <span>✕</span> {t('50 dossiers patients (seuil atteint)')}
                                </li>
                                <li className="flex items-center gap-2 text-slate-700 dark:text-slate-300">
                                    <span className="text-emerald-600">✓</span> {t('1 praticien uniquement')}
                                </li>
                                <li className="flex items-center gap-2 text-slate-700 dark:text-slate-300">
                                    <span className="text-emerald-600">✓</span> {t("Agenda & Salle d'attente")}
                                </li>
                                <li className="flex items-center gap-2 text-slate-400 dark:text-slate-500">
                                    <span>✕</span> {t('Feuilles de soins CNSS / CNOPS')}
                                </li>
                                <li className="flex items-center gap-2 text-slate-400 dark:text-slate-500">
                                    <span>✕</span> {t('Comptes assistantes & permissions')}
                                </li>
                            </ul>
                        </div>
                    </div>

                    {/* Pro Plan card (Hero) */}
                    <div className="p-5 rounded-2xl border-2 border-[#0f4c5c] dark:border-[#2a9d8f] bg-white dark:bg-slate-900 relative shadow-lg ring-4 ring-[#0f4c5c]/10 dark:ring-[#2a9d8f]/20 flex flex-col justify-between">
                        <div className="absolute -top-3 end-4 bg-[#0f4c5c] dark:bg-[#2a9d8f] text-white text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full shadow">
                            {t('Populaire')}
                        </div>
                        <div>
                            <div className="flex items-center justify-between">
                                <span className="font-extrabold text-[#0f4c5c] dark:text-[#2a9d8f] text-sm">{t('DentiCare Pro')}</span>
                                <span className="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">{t('Actif en 1 clic')}</span>
                            </div>
                            <p className="text-2xl font-black text-slate-900 dark:text-white mt-2">
                                199 {t('DH')} <span className="text-xs font-normal text-slate-500 dark:text-slate-400">/ {t('mois')}</span>
                            </p>
                            <ul className="mt-4 space-y-2 text-xs text-slate-700 dark:text-slate-200">
                                <li className="flex items-center gap-2 font-bold text-[#0f4c5c] dark:text-[#2a9d8f]">
                                    <span>✓</span> {t('Dossiers patients ILLIMITÉS')}
                                </li>
                                <li className="flex items-center gap-2 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400">✓</span> {t("Jusqu'à 2 comptes (1 Dentiste + 1 Assistante)")}
                                </li>
                                <li className="flex items-center gap-2 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400">✓</span> {t('Feuilles de soins CNSS / CNOPS & Devis')}
                                </li>
                                <li className="flex items-center gap-2 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400">✓</span> {t('Rappels RDV WhatsApp en 1-clic')}
                                </li>
                                <li className="flex items-center gap-2 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400">✓</span> {t("Chiffre d'affaires & Sauvegarde Loi 09-08")}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                {/* Guarantee / Info */}
                <div className="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800 pt-4">
                    <span className="flex items-center gap-1.5">
                        <svg className="w-4 h-4 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                        </svg>
                        <span>{t('Facturation mensuelle en Dirhams (DH) • Sans engagement • Annulation en 1 clic')}</span>
                    </span>
                    <button
                        type="button"
                        onClick={() => handleUpgrade('clinic')}
                        className="text-[#0f4c5c] dark:text-[#2a9d8f] hover:underline font-bold text-xs"
                    >
                        {t('Besoin de la formule Clinic (499 DH) ?')} <span className="inline-block rtl:rotate-180">→</span>
                    </button>
                </div>

                {/* Actions */}
                <div className="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2.5 text-xs font-bold text-slate-600 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition"
                    >
                        {t('Plus tard')}
                    </button>
                    <button
                        type="button"
                        onClick={() => handleUpgrade('pro')}
                        className="px-6 py-2.5 text-xs font-bold text-white bg-[#0f4c5c] hover:bg-[#0f4c5c]/90 dark:bg-[#2a9d8f] dark:hover:bg-[#2a9d8f]/90 rounded-xl shadow-lg shadow-[#0f4c5c]/25 hover:shadow-[#0f4c5c]/35 transition flex items-center gap-2"
                    >
                        <span>{t('Passer à DentiCare Pro (199 DH / mois)')}</span>
                        <svg className="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </div>
        </Modal>
    );
}
