import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import UpgradeModal from '@/Components/UpgradeModal';
import { Head, useForm, router, Link, usePage } from '@inertiajs/react';

export default function CabinetSettings({ auth, cabinet, patientCount, activeUsersCount, plans, subscriptionEndsAtFormatted, isLocalEnv }) {
    const [showUpgradeModal, setShowUpgradeModal] = useState(false);
    const { errors, flash } = usePage().props;

    const { data, setData, put, processing, recentlySuccessful } = useForm({
        name: cabinet.name || '',
        phone: cabinet.phone || '',
        address: cabinet.address || '',
        city: cabinet.city || '',
    });

    const handleUpdateCabinet = (e) => {
        e.preventDefault();
        put(route('cabinet.update'));
    };

    const handlePlanChange = (plan) => {
        router.post(route('subscription.change'), { plan });
    };

    const handleDemo50Patients = () => {
        if (route().has('cabinet.demo.limit')) {
            router.post(route('cabinet.demo.limit'));
        }
    };

    const isDentist = auth.user?.is_dentist;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2">
                            <span className="text-xs font-bold uppercase tracking-wider text-[#0f4c5c] dark:text-[#2a9d8f] bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/15 px-2.5 py-0.5 rounded-full border border-[#0f4c5c]/20 dark:border-[#2a9d8f]/30">
                                Abonnements & Cabinet
                            </span>
                            <span className="text-xs text-slate-400">•</span>
                            <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">Cabinet ID #{cabinet.id}</span>
                            {cabinet.subscription_ends_at && (
                                <>
                                    <span className="text-xs text-slate-400">•</span>
                                    <span className="text-xs text-slate-500 dark:text-slate-400">
                                        Renouvellement : {subscriptionEndsAtFormatted}
                                    </span>
                                </>
                            )}
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 dark:text-white mt-1">
                            Abonnements & Paramètres du Cabinet
                        </h1>
                    </div>

                    {isDentist && (
                        <div className="flex items-center gap-2.5 flex-wrap self-start sm:self-auto">
                            <Link
                                href={route('settings.branding')}
                                className="px-4 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-700 font-bold text-xs transition flex items-center gap-2"
                            >
                                <span>🎨 Documents & Carte de Visite →</span>
                            </Link>
                            <Link
                                href={route('team.index')}
                                className="px-4 py-2.5 rounded-2xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#238276] text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                            >
                                <span>👥 Gérer l'Équipe & Permissions →</span>
                            </Link>
                        </div>
                    )}
                </div>
            }
        >
            <Head title="Abonnements & Cabinet - DentiCare Maroc" />

            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
            />

            {/* Banner for pending plan upgrade request */}
            {cabinet.pending_plan && (
                <div className="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-sm flex items-start gap-3 shadow-sm animate-fade-in">
                    <span className="text-lg">⏳</span>
                    <div className="flex-1">
                        <h4 className="font-bold text-sm">Demande d'abonnement en cours de validation</h4>
                        <p className="mt-0.5 text-xs text-amber-700 dark:text-amber-300">
                            Votre demande de passage au forfait <strong className="uppercase font-bold">{cabinet.pending_plan}</strong> a été enregistrée. Le forfait sera activé après validation du paiement.
                        </p>
                    </div>
                </div>
            )}

            {/* Error / Alert banner if downgrade or operation failed */}
            {(errors.plan || flash?.error) && (
                <div className="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm flex items-start gap-3 shadow-sm animate-fade-in">
                    <span className="text-lg">⚠️</span>
                    <div className="flex-1">
                        <h4 className="font-bold text-sm">Action impossible</h4>
                        <p className="mt-0.5 text-xs text-rose-700 dark:text-rose-300">
                            {errors.plan || flash?.error}
                        </p>
                    </div>
                </div>
            )}

            {/* Test Helper Card for Freemium Limit (Environnement local uniquement) */}
            {isLocalEnv && (
                <div className="mb-8 p-6 rounded-2xl bg-gradient-to-r from-[#0f4c5c] via-slate-900 to-slate-900 text-white shadow-lg relative overflow-hidden">
                    <div className="absolute top-0 right-0 -mt-10 -mr-10 w-44 h-44 bg-[#2a9d8f]/20 rounded-full blur-3xl pointer-events-none" />
                    <div className="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 relative z-10">
                        <div>
                            <span className="text-[10px] uppercase font-black tracking-wider px-2 py-0.5 rounded bg-amber-400 text-amber-950">
                                Simulateur Freemium Maroc (Local)
                            </span>
                            <h2 className="text-lg font-bold mt-1 text-white">
                                Tester le Seuil de 50 Patients et la Modale "Passer à DentiCare Pro"
                            </h2>
                            <p className="text-xs text-teal-100/80 mt-0.5">
                                Votre cabinet compte actuellement <strong className="text-white">{patientCount} dossier(s) patient(s)</strong> et <strong className="text-white">{activeUsersCount} utilisateur(s) actif(s)</strong> sur la formule <strong className="uppercase text-amber-300">{cabinet.plan}</strong>.
                            </p>
                        </div>

                        <div className="flex items-center gap-3 shrink-0">
                            <button
                                type="button"
                                onClick={handleDemo50Patients}
                                className="px-4 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md transition"
                            >
                                ⚡ Amener le cabinet à 50 patients
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Plans Comparison & SaaS Pricing in Moroccan Dirhams (DH) */}
            <div className="mb-10">
                <div className="flex items-center justify-between mb-6">
                    <div>
                        <h2 className="text-xl font-black text-slate-900 dark:text-white">
                            Grille Tarifaire DentiCare (Maroc)
                        </h2>
                        <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Facturation 100% en Dirhams (DH). Changez de formule en 1 clic selon l'évolution de votre activité.
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
                    {/* PLAN 1 : GRATUIT */}
                    <div className={`p-6 rounded-2xl border transition-all flex flex-col justify-between relative bg-white dark:bg-slate-900 ${
                        cabinet.plan === 'free'
                            ? 'border-2 border-[#0f4c5c] dark:border-[#2a9d8f] shadow-xl ring-4 ring-[#0f4c5c]/10 dark:ring-[#2a9d8f]/20'
                            : 'border-slate-200 dark:border-slate-800 shadow-sm hover:border-slate-300 dark:hover:border-slate-700'
                    }`}>
                        <div>
                            <div className="flex items-center justify-between">
                                <span className="font-extrabold text-base text-slate-900 dark:text-white">
                                    DentiCare Gratuit
                                </span>
                                {cabinet.plan === 'free' && (
                                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-teal-50 dark:bg-teal-950/70 text-[#0f4c5c] dark:text-[#2a9d8f] border border-[#0f4c5c]/20 dark:border-[#2a9d8f]/30">
                                        Forfait Actuel
                                    </span>
                                )}
                            </div>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Pour démarrer votre cabinet
                            </p>
                            <p className="text-3xl font-black text-slate-900 dark:text-white mt-4">
                                0 DH <span className="text-xs font-normal text-slate-500 dark:text-slate-400">/ mois</span>
                            </p>

                            <ul className="mt-6 space-y-2.5 text-xs">
                                <li className="flex items-start gap-2.5 font-bold text-slate-900 dark:text-white">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Jusqu'à 50 dossiers patients <span className="text-[#0f4c5c] dark:text-[#2a9d8f]">({patientCount} / 50 créés)</span></span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-700 dark:text-slate-300">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>1 seul compte utilisateur (Praticien uniquement)</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-700 dark:text-slate-300">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Agenda, Salle d'attente & Odontogramme de base</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-700 dark:text-slate-300">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Ordonnances & Encaissement journalier</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-400 dark:text-slate-500 opacity-60">
                                    <span className="text-rose-500 mt-0.5">✕</span>
                                    <span>Comptes assistantes & gestion des permissions</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-400 dark:text-slate-500 opacity-60">
                                    <span className="text-rose-500 mt-0.5">✕</span>
                                    <span>Feuilles de soins CNSS / CNOPS & Devis PDF</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-400 dark:text-slate-500 opacity-60">
                                    <span className="text-rose-500 mt-0.5">✕</span>
                                    <span>Chiffre d'affaires & Statistiques globales</span>
                                </li>
                                <li className="flex items-start gap-2.5 text-slate-400 dark:text-slate-500 opacity-60">
                                    <span className="text-rose-500 mt-0.5">✕</span>
                                    <span>Assistant IA DentiCare (Darija/FR/AR)</span>
                                </li>
                            </ul>
                        </div>

                        <div className="mt-8 pt-4 border-t border-slate-100 dark:border-slate-800">
                            {cabinet.plan === 'free' ? (
                                <button
                                    disabled
                                    className="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-xs font-bold cursor-default flex items-center justify-center gap-1.5"
                                >
                                    <span>✓ Formule Active</span>
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => handlePlanChange('free')}
                                    disabled={!isDentist}
                                    className="w-full py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold transition disabled:opacity-50"
                                >
                                    Rétrograder en Gratuit
                                </button>
                            )}
                        </div>
                    </div>

                    {/* PLAN 2 : PRO (POPULAIRE) */}
                    <div className={`p-6 rounded-2xl border-2 transition-all flex flex-col justify-between relative bg-white dark:bg-slate-900 ${
                        cabinet.plan === 'pro'
                            ? 'border-[#0f4c5c] dark:border-[#2a9d8f] shadow-2xl ring-4 ring-[#0f4c5c]/15 dark:ring-[#2a9d8f]/20'
                            : 'border-[#0f4c5c]/60 dark:border-[#2a9d8f]/60 shadow-md hover:border-[#0f4c5c] dark:hover:border-[#2a9d8f]'
                    }`}>
                        <div className="absolute -top-3.5 right-6 bg-[#0f4c5c] dark:bg-[#2a9d8f] text-white text-[10px] font-black uppercase px-3 py-1 rounded-full shadow-md flex items-center gap-1">
                            <span>⭐</span>
                            <span>Populaire</span>
                        </div>

                        <div>
                            <div className="flex items-center justify-between">
                                <span className="font-extrabold text-base text-[#0f4c5c] dark:text-[#2a9d8f]">
                                    DentiCare Pro
                                </span>
                                {cabinet.plan === 'pro' && (
                                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-teal-50 dark:bg-teal-950/70 text-[#0f4c5c] dark:text-[#2a9d8f] border border-[#0f4c5c]/20 dark:border-[#2a9d8f]/30">
                                        Forfait Actuel
                                    </span>
                                )}
                            </div>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Pour les cabinets en plein exercice
                            </p>
                            <p className="text-3xl font-black text-slate-900 dark:text-white mt-4">
                                199 DH <span className="text-xs font-normal text-slate-500 dark:text-slate-400">/ mois</span>
                            </p>

                            <ul className="mt-6 space-y-2.5 text-xs text-slate-700 dark:text-slate-200">
                                <li className="flex items-start gap-2.5 font-bold text-[#0f4c5c] dark:text-[#2a9d8f]">
                                    <span className="mt-0.5">✓</span>
                                    <span>Dossiers patients ILLIMITÉS</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Jusqu'à 2 comptes (1 Praticien + 1 Assistante avec permissions)</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Suivi des reliquats, Devis & Journal de caisse</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Feuilles de soins CNSS / CNOPS & Mutuelles pré-remplies</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Rappels RDV WhatsApp en 1-clic & Import CSV</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Chiffre d'affaires, Statistiques & Sauvegarde sécurisée (Loi 09-08)</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Assistant IA DentiCare (100 messages / mois)</span>
                                </li>
                            </ul>
                        </div>

                        <div className="mt-8 pt-4 border-t border-slate-100 dark:border-slate-800">
                            {cabinet.plan === 'pro' ? (
                                <button
                                    disabled
                                    className="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-xs font-bold cursor-default flex items-center justify-center gap-1.5"
                                >
                                    <span>✓ Formule Active</span>
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => handlePlanChange('pro')}
                                    disabled={!isDentist}
                                    className="w-full py-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#238276] text-white text-xs font-bold shadow-md shadow-[#0f4c5c]/25 transition disabled:opacity-50"
                                >
                                    {cabinet.plan === 'clinic' ? 'Rétrograder en Pro (199 DH)' : 'Passer à DentiCare Pro (199 DH)'}
                                </button>
                            )}
                        </div>
                    </div>

                    {/* PLAN 3 : CLINIC */}
                    <div className={`p-6 rounded-2xl border transition-all flex flex-col justify-between relative bg-white dark:bg-slate-900 ${
                        cabinet.plan === 'clinic'
                            ? 'border-2 border-purple-500 dark:border-purple-400 shadow-2xl ring-4 ring-purple-500/15 dark:ring-purple-400/20'
                            : 'border-slate-200 dark:border-slate-800 shadow-sm hover:border-purple-300 dark:hover:border-purple-700'
                    }`}>
                        <div>
                            <div className="flex items-center justify-between">
                                <span className="font-extrabold text-base text-slate-900 dark:text-white">
                                    DentiCare Clinic
                                </span>
                                {cabinet.plan === 'clinic' && (
                                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-50 dark:bg-purple-950/70 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                        Forfait Actuel
                                    </span>
                                )}
                            </div>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Centres dentaires & cliniques multi-fauteuils
                            </p>
                            <p className="text-3xl font-black text-slate-900 dark:text-white mt-4">
                                499 DH <span className="text-xs font-normal text-slate-500 dark:text-slate-400">/ mois</span>
                            </p>

                            <ul className="mt-6 space-y-2.5 text-xs text-slate-700 dark:text-slate-200">
                                <li className="flex items-start gap-2.5 font-bold text-purple-700 dark:text-purple-300">
                                    <span className="mt-0.5">✓</span>
                                    <span>Tout le plan DentiCare Pro inclus</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-bold text-purple-700 dark:text-purple-300">
                                    <span className="mt-0.5">✓</span>
                                    <span>Praticiens & Assistantes ILLIMITÉS (multi-fauteuils)</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Agenda multi-praticiens & Gestion des prothésistes (Labo)</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Upload illimité de radios panoramiques & documents</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-medium">
                                    <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                    <span>Support dédié prioritaire WhatsApp & Téléphone 7j/7</span>
                                </li>
                                <li className="flex items-start gap-2.5 font-bold text-purple-700 dark:text-purple-300">
                                    <span className="mt-0.5">✓</span>
                                    <span>Assistant IA DentiCare ILLIMITÉ (multi-fauteuils)</span>
                                </li>
                            </ul>
                        </div>

                        <div className="mt-8 pt-4 border-t border-slate-100 dark:border-slate-800">
                            {cabinet.plan === 'clinic' ? (
                                <button
                                    disabled
                                    className="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-xs font-bold cursor-default flex items-center justify-center gap-1.5"
                                >
                                    <span>✓ Formule Active</span>
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={() => handlePlanChange('clinic')}
                                    disabled={!isDentist}
                                    className="w-full py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 dark:bg-purple-500 dark:hover:bg-purple-600 text-white text-xs font-bold shadow-md shadow-purple-600/25 transition disabled:opacity-50"
                                >
                                    Passer à DentiCare Clinic (499 DH)
                                </button>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Cabinet Info Form */}
            <div className="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm max-w-2xl">
                <h2 className="text-lg font-black text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-slate-800">
                    Coordonnées du Cabinet Dentaire
                </h2>

                <form onSubmit={handleUpdateCabinet} className="mt-6 space-y-4">
                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Raison Sociale / Nom du cabinet *
                        </label>
                        <input
                            type="text"
                            required
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className="w-full text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:border-[#0f4c5c] dark:focus:border-[#2a9d8f] focus:ring-[#0f4c5c] dark:focus:ring-[#2a9d8f]"
                        />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Téléphone fixe / Contact
                            </label>
                            <input
                                type="text"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                placeholder="05 22 XX XX XX"
                                className="w-full text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:border-[#0f4c5c] dark:focus:border-[#2a9d8f] focus:ring-[#0f4c5c] dark:focus:ring-[#2a9d8f]"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                Ville
                            </label>
                            <input
                                type="text"
                                value={data.city}
                                onChange={(e) => setData('city', e.target.value)}
                                placeholder="Casablanca, Rabat, Tanger..."
                                className="w-full text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:border-[#0f4c5c] dark:focus:border-[#2a9d8f] focus:ring-[#0f4c5c] dark:focus:ring-[#2a9d8f]"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Adresse
                        </label>
                        <input
                            type="text"
                            value={data.address}
                            onChange={(e) => setData('address', e.target.value)}
                            placeholder="Boulevard Zerktouni, Immeuble..."
                            className="w-full text-sm rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white focus:border-[#0f4c5c] dark:focus:border-[#2a9d8f] focus:ring-[#0f4c5c] dark:focus:ring-[#2a9d8f]"
                        />
                    </div>

                    <div className="pt-4 flex items-center justify-between">
                        {recentlySuccessful && (
                            <span className="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                ✓ Enregistré avec succès
                            </span>
                        )}
                        <button
                            type="submit"
                            disabled={processing}
                            className="ml-auto px-6 py-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#238276] text-white font-bold text-xs shadow-md transition disabled:opacity-50"
                        >
                            Sauvegarder les Coordonnées
                        </button>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
