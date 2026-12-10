import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import Odontogram from '@/Components/Odontogram';
import ToothActionModal from '@/Components/ToothActionModal';
import TreatmentPlanTable from '@/Components/TreatmentPlanTable';
import PatientDocumentsTab from '@/Components/PatientDocumentsTab';
import PrescriptionModal from '@/Components/PrescriptionModal';
import QuickPatientPaymentModal from '@/Components/QuickPatientPaymentModal';
import UpgradeModal from '@/Components/UpgradeModal';
import { Head, Link, useForm, router } from '@inertiajs/react';

export default function PatientsShow({ auth, patient, medications = [] }) {
    const user = auth.user;
    const [activeTab, setActiveTab] = useState('clinical'); // 'clinical', 'documents', 'admin'
    const [showEditModal, setShowEditModal] = useState(false);
    const [selectedTooth, setSelectedTooth] = useState(null);
    const [showToothModal, setShowToothModal] = useState(false);
    const [showPrescriptionModal, setShowPrescriptionModal] = useState(false);
    const [showPaymentModal, setShowPaymentModal] = useState(false);
    const [showUpgradeModal, setShowUpgradeModal] = useState(false);
    const [upgradeModalData, setUpgradeModalData] = useState(null);

    const hasAllergies = !emptyString(patient.allergies);
    const hasHistory = !emptyString(patient.medical_history);
    const hasMedicalAlerts = hasAllergies || hasHistory;

    // Calculs financiers stricts : Total réalisé, Total payé, Reliquat
    const totalSoinsRealises = Number(patient.total_billed || 0);
    const totalPaye = Number(patient.total_paid || 0);
    const reliquatRestant = Number(patient.unpaid_balance || 0);

    const { data, setData, put, processing, errors } = useForm({
        first_name: patient.first_name || '',
        last_name: patient.last_name || '',
        birth_date: patient.birth_date ? patient.birth_date.split('T')[0] : '',
        phone: patient.phone || '',
        cin: patient.cin || '',
        address: patient.address || '',
        insurance_type: patient.insurance_type || 'none',
        insurance_number: patient.insurance_number || '',
        allergies: patient.allergies || '',
        medical_history: patient.medical_history || '',
        email: patient.email || '',
        notes: patient.notes || '',
    });

    const handleUpdate = (e) => {
        e.preventDefault();
        put(route('patients.update', patient.id), {
            onSuccess: () => setShowEditModal(false),
        });
    };

    const handleDelete = () => {
        if (!user.is_dentist) {
            alert("Interdiction : Seul le chirurgien-dentiste peut supprimer définitivement un dossier patient.");
            return;
        }

        if (confirm(`Confirmez-vous la suppression définitive du dossier de ${patient.full_name} ? Cette action est irréversible.`)) {
            router.delete(route('patients.destroy', patient.id));
        }
    };

    const handleSelectTooth = (tooth) => {
        setSelectedTooth(tooth);
        setShowToothModal(true);
    };

    return (
        <AuthenticatedLayout>
            <Head title={`Dossier ${patient.full_name} - DentiCare`} />

            {/* BANDEAU ROUGE FIXE ET TRÈS VISIBLE EN HAUT DE L'ÉCRAN SI ALLERGIES OU ANTÉCÉDENTS */}
            {hasMedicalAlerts && (
                <div className="mb-6 -mt-2 p-4 rounded-2xl bg-red-50 dark:bg-red-950/60 text-red-800 dark:text-red-200 border-2 border-red-200 dark:border-red-800/60 shadow-lg shadow-red-900/10 animate-fade-in relative overflow-hidden transition-colors duration-200">
                    <div className="flex items-start sm:items-center gap-3.5 relative z-10">
                        <div className="w-11 h-11 rounded-xl bg-red-600 dark:bg-red-700 text-white flex items-center justify-center font-black text-xl shrink-0 shadow-md">
                            🚨
                        </div>
                        <div className="flex-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-black uppercase tracking-wider text-[11px] px-2.5 py-0.5 rounded-full bg-red-200/60 dark:bg-red-900/60 text-red-900 dark:text-red-100 border border-red-300 dark:border-red-700">
                                    Vigilance Fauteuil • Risque Médical
                                </span>
                                <span className="text-xs font-black tracking-widest uppercase text-red-800 dark:text-red-200">
                                    ALERTES MÉDICALES DU PATIENT :
                                </span>
                            </div>

                            <div className="mt-1 text-sm font-extrabold flex flex-wrap gap-x-4 gap-y-1">
                                {hasAllergies && (
                                    <span className="flex items-center gap-1.5 text-red-900 dark:text-red-100">
                                        <span className="underline decoration-red-400">Allergies :</span>
                                        <span className="bg-red-100 dark:bg-red-900/40 px-2 py-0.5 rounded-lg border border-red-300/50 dark:border-red-700/50">{patient.allergies}</span>
                                    </span>
                                )}
                                {hasHistory && (
                                    <span className="flex items-center gap-1.5 text-red-800 dark:text-red-200">
                                        <span className="underline decoration-red-300">Antécédents :</span>
                                        <span className="bg-red-100/60 dark:bg-red-900/30 px-2 py-0.5 rounded-lg">{patient.medical_history}</span>
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* Header du Dossier Patient & Barre d'Actions d'Impression PDF */}
            <div className="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm mb-6 flex flex-col gap-5 transition-colors duration-200">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div className="flex items-center gap-4">
                        <Link
                            href={route('patients.index')}
                            className="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center transition font-bold"
                            title="Retour au répertoire"
                        >
                            ←
                        </Link>
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="text-xs font-black uppercase text-[#2a9d8f] dark:text-[#2a9d8f] bg-[#2a9d8f]/10 dark:bg-[#2a9d8f]/20 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20 dark:border-[#2a9d8f]/40">
                                    Dossier #{patient.id}
                                </span>
                                {patient.cin && (
                                    <span className="text-xs font-mono font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border dark:border-slate-700 px-2 py-0.5 rounded">
                                        CIN : {patient.cin}
                                    </span>
                                )}
                                <span className="text-xs text-slate-400 dark:text-slate-600">•</span>
                                <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">Cabinet DentiCare</span>
                            </div>
                            <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-cyan-300 mt-0.5">
                                {patient.full_name}
                            </h1>
                        </div>
                    </div>

                    {/* BOUTONS D'IMPRESSION PDF & ACTIONS RAPIDES */}
                    <div className="flex items-center gap-2 flex-wrap">
                        {/* Imprimer Devis A4 */}
                        <a
                            href={route('pdf.quote', patient.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 font-bold text-xs transition flex items-center gap-1.5 shadow-xs"
                            title="Imprimer ou télécharger le devis format A4"
                        >
                            <span>📑</span>
                            <span>Devis A4</span>
                        </a>

                        {/* Imprimer Facture A4 */}
                        <a
                            href={route('pdf.invoice', patient.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 font-bold text-xs transition flex items-center gap-1.5 shadow-xs"
                            title="Imprimer ou télécharger la facture d'honoraires format A4"
                        >
                            <span>🧾</span>
                            <span>Facture A4</span>
                        </a>

                        {/* Imprimer Feuille de Soins Mutuelle A4 (Soumis au Plan Pro / Clinic) */}
                        {auth.cabinet?.can_export_mutual_forms === false ? (
                            <button
                                type="button"
                                onClick={() => {
                                    setUpgradeModalData({
                                        message: "L'impression des feuilles de soins CNSS / CNOPS et mutuelles pré-remplies est une fonctionnalité réservée aux forfaits DentiCare Pro et Clinic.",
                                    });
                                    setShowUpgradeModal(true);
                                }}
                                className="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-950/40 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 font-bold text-xs transition flex items-center gap-1.5 shadow-xs"
                                title="Feuille de soins CNSS / CNOPS (Réservé DentiCare Pro & Clinic)"
                            >
                                <span>🩻</span>
                                <span>Feuille Soins A4</span>
                                <span className="text-[9px] bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 font-black px-1.5 py-0.5 rounded">PRO</span>
                            </button>
                        ) : (
                            <a
                                href={route('pdf.insurance', patient.id)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 font-bold text-xs transition flex items-center gap-1.5 shadow-xs"
                                title="Feuille de soins CNSS / CNOPS pré-remplie"
                            >
                                <span>🩻</span>
                                <span>Feuille Soins A4</span>
                            </a>
                        )}

                        {/* Nouvelle Ordonnance A5 (Dentiste uniquement) */}
                        {user?.is_dentist && (
                            <button
                                type="button"
                                onClick={() => setShowPrescriptionModal(true)}
                                className="px-3.5 py-2 rounded-xl bg-[#2a9d8f]/10 dark:bg-[#2a9d8f]/20 hover:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-teal-300 border border-[#2a9d8f]/30 font-black text-xs transition flex items-center gap-1.5"
                            >
                                <span>💊</span>
                                <span>Ordonnance A5</span>
                            </button>
                        )}

                        {/* Encaisser un règlement */}
                        {(user?.is_dentist || user?.permissions?.record_payments) && (
                            <button
                                type="button"
                                onClick={() => setShowPaymentModal(true)}
                                className="px-4 py-2 rounded-xl bg-[#0f4c5c] hover:bg-[#0f4c5c]/90 dark:bg-[#146c82] dark:hover:bg-[#0f4c5c] text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-1.5"
                            >
                                <span>💰</span>
                                <span>Encaisser</span>
                            </button>
                        )}

                        {/* Modifier Fiche */}
                        <button
                            type="button"
                            onClick={() => setShowEditModal(true)}
                            className="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs transition"
                        >
                            Modifier
                        </button>

                        {/* RBAC Supprimer Dossier */}
                        {user.is_dentist && (
                            <button
                                type="button"
                                onClick={handleDelete}
                                className="px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 font-bold text-xs transition"
                                title="Supprimer définitivement le dossier"
                            >
                                Supprimer
                            </button>
                        )}
                    </div>
                </div>

                {/* BARRE D'ONGLETS : Dossier Clinique & Odontogramme | Radios & Documents | Fiche Admin & Facturation */}
                <div className="flex items-center gap-2 border-t border-slate-100 dark:border-slate-800 pt-4 overflow-x-auto">
                    <button
                        type="button"
                        onClick={() => setActiveTab('clinical')}
                        className={`flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-black transition whitespace-nowrap ${
                            activeTab === 'clinical'
                                ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white shadow-md shadow-[#0f4c5c]/20'
                                : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'
                        }`}
                    >
                        <span>🦷</span>
                        <span>Dossier Clinique & Odontogramme</span>
                        {patient.dental_acts?.length > 0 && (
                            <span className={`px-2 py-0.5 rounded-full text-[10px] ${
                                activeTab === 'clinical' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'
                            }`}>
                                {patient.dental_acts.length}
                            </span>
                        )}
                    </button>

                    <button
                        type="button"
                        onClick={() => setActiveTab('documents')}
                        className={`flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-black transition whitespace-nowrap ${
                            activeTab === 'documents'
                                ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white shadow-md shadow-[#0f4c5c]/20'
                                : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'
                        }`}
                    >
                        <span>🩻</span>
                        <span>Radios & Documents</span>
                        {patient.documents?.length > 0 && (
                            <span className={`px-2 py-0.5 rounded-full text-[10px] ${
                                activeTab === 'documents' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300'
                            }`}>
                                {patient.documents.length}
                            </span>
                        )}
                    </button>

                    <button
                        type="button"
                        onClick={() => setActiveTab('admin')}
                        className={`flex items-center gap-2 px-4 py-2 rounded-2xl text-xs font-black transition whitespace-nowrap ${
                            activeTab === 'admin'
                                ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white shadow-md shadow-[#0f4c5c]/20'
                                : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'
                        }`}
                    >
                        <span>📋</span>
                        <span>Facturation, Reliquats & Ordonnances</span>
                        {reliquatRestant > 0 && (
                            <span className="px-2 py-0.5 rounded-full text-[10px] bg-rose-100 dark:bg-rose-950/80 text-rose-800 dark:text-rose-200 font-bold border border-rose-200 dark:border-rose-800">
                                Impayé {reliquatRestant} DH
                            </span>
                        )}
                    </button>
                </div>
            </div>

            {/* CONTENU DE L'ONGLET SÉLECTIONNÉ */}

            {/* ONGLET 1 : DOSSIER CLINIQUE & ODONTOGRAMME */}
            {activeTab === 'clinical' && (
                <div className="space-y-6">
                    {(user?.is_dentist || user?.permissions?.view_clinical_notes) ? (
                        <>
                            <Odontogram
                                teethStatus={patient.teeth_status_map || {}}
                                selectedTooth={selectedTooth}
                                onSelectTooth={handleSelectTooth}
                            />

                            <TreatmentPlanTable
                                acts={patient.dental_acts || []}
                                patient={patient}
                                user={user}
                            />
                        </>
                    ) : (
                        <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 p-12 text-center transition-colors">
                            <div className="w-16 h-16 rounded-3xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center font-black text-2xl mx-auto mb-3">
                                🔒
                            </div>
                            <h3 className="text-sm font-black text-slate-800 dark:text-white">Accès au Dossier Clinique Restreint</h3>
                            <p className="text-xs text-slate-400 dark:text-slate-500 mt-1 max-w-md mx-auto">
                                La consultation de l'odontogramme et du plan de traitement n'a pas été autorisée sur votre compte assistante par le praticien titulaire.
                            </p>
                        </div>
                    )}
                </div>
            )}

            {/* ONGLET 2 : RADIOS & DOCUMENTS */}
            {activeTab === 'documents' && (
                <PatientDocumentsTab
                    patient={patient}
                    documents={patient.documents || []}
                    user={user}
                />
            )}

            {/* ONGLET 3 : FACTURATION, RELIQUATS & ORDONNANCES */}
            {activeTab === 'admin' && (
                <div className="space-y-6">
                    {/* LES 3 COMPTEURS CLAIRS DE FACTURATION DEMANDÉS */}
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        {/* 1. Total des soins réalisés */}
                        <div className="p-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm transition-colors duration-200">
                            <span className="text-[11px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500 block">
                                Total des Soins Réalisés
                            </span>
                            <div className="mt-2 text-2xl font-black text-slate-900 dark:text-white font-mono">
                                {totalSoinsRealises.toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </div>
                            <span className="text-xs text-slate-400 dark:text-slate-500 mt-1 block">
                                Somme des actes au statut « Réalisé »
                            </span>
                        </div>

                        {/* 2. Total payé */}
                        <div className="p-6 bg-white dark:bg-slate-900 rounded-3xl border border-emerald-200/80 dark:border-emerald-800/80 bg-emerald-50/30 dark:bg-emerald-950/20 shadow-sm transition-colors duration-200">
                            <span className="text-[11px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300 block">
                                Total Encaissé / Réglé
                            </span>
                            <div className="mt-2 text-2xl font-black text-emerald-700 dark:text-emerald-300 font-mono">
                                {totalPaye.toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </div>
                            <span className="text-xs text-emerald-700 dark:text-emerald-400 mt-1 block">
                                Somme des versements perçus
                            </span>
                        </div>

                        {/* 3. Reste à payer / Reliquat */}
                        <div className={`p-6 rounded-3xl border shadow-sm transition-colors duration-200 ${
                            reliquatRestant > 0
                                ? 'bg-rose-50/80 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/70 text-rose-950 dark:text-rose-200'
                                : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200'
                        }`}>
                            <div className="flex items-center justify-between">
                                <span className={`text-[11px] font-black uppercase tracking-wider block ${
                                    reliquatRestant > 0 ? 'text-rose-800 dark:text-rose-300' : 'text-slate-400 dark:text-slate-500'
                                }`}>
                                    Reste à Payer / Reliquat
                                </span>
                                {reliquatRestant > 0 && (
                                    <button
                                        type="button"
                                        onClick={() => setShowPaymentModal(true)}
                                        className="text-[11px] font-black text-white bg-rose-600 hover:bg-rose-700 px-2.5 py-0.5 rounded-full transition shadow-xs"
                                    >
                                        + Encaisser le solde
                                    </button>
                                )}
                            </div>
                            <div className={`mt-2 text-2xl font-black font-mono ${
                                reliquatRestant > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'
                            }`}>
                                {reliquatRestant.toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                            </div>
                            <span className={`text-xs mt-1 block ${
                                reliquatRestant > 0 ? 'text-rose-800 dark:text-rose-400 font-semibold' : 'text-slate-400 dark:text-slate-500'
                            }`}>
                                {reliquatRestant > 0 ? 'Solde débiteur à régulariser' : 'Dossier à jour • Aucun impayé'}
                            </span>
                        </div>
                    </div>

                    {/* DEUX COLONNES : RÈGLEMENTS / REÇUS PDF & ORDONNANCES MÉDICALES A5 */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {/* COLONNE GAUCHE : HISTORIQUE DES PAIEMENTS & REÇUS PDF */}
                        <div className="p-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex flex-col justify-between transition-colors duration-200">
                            <div>
                                <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                                    <div>
                                        <h3 className="text-base font-black text-[#0f4c5c] dark:text-cyan-300">
                                            Versements & Reçus de Caisse ({patient.payments?.length || 0})
                                        </h3>
                                        <p className="text-xs text-slate-400 dark:text-slate-500">
                                            Téléchargement des reçus de paiement officiels format A5.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowPaymentModal(true)}
                                        className="text-xs font-bold text-[#2a9d8f] hover:underline"
                                    >
                                        + Encaisser
                                    </button>
                                </div>

                                <div className="mt-4 space-y-2.5 max-h-72 overflow-y-auto pr-1">
                                    {(!patient.payments || patient.payments.length === 0) ? (
                                        <div className="py-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                            Aucun règlement enregistré pour ce dossier.
                                        </div>
                                    ) : (
                                        patient.payments.map((p) => (
                                            <div
                                                key={p.id}
                                                className="p-3.5 rounded-2xl bg-[#f8fafc] dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/80 transition-colors"
                                            >
                                                <div>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono font-black text-emerald-700 dark:text-emerald-300 text-sm">
                                                            {Number(p.amount).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                                                        </span>
                                                        <span className="font-bold text-slate-700 dark:text-slate-300 capitalize bg-white dark:bg-slate-800 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 text-[10px]">
                                                            {p.payment_method === 'cash' ? '💵 Espèces' :
                                                             p.payment_method === 'card' ? '💳 Carte/TPE' :
                                                             p.payment_method === 'check' ? '🏦 Chèque' : '🌐 Virement'}
                                                        </span>
                                                    </div>
                                                    <p className="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                                        Le {new Date(p.paid_at).toLocaleDateString('fr-FR')} • {p.recorded_by?.name || 'Accueil'}
                                                        {p.reference && ` • Réf : ${p.reference}`}
                                                    </p>
                                                </div>

                                                <a
                                                    href={route('pdf.receipt', p.id)}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-[#0f4c5c] text-slate-700 dark:text-slate-200 hover:text-white dark:hover:text-white border border-slate-200 dark:border-slate-700 font-bold text-[11px] transition shadow-xs flex items-center gap-1.5 shrink-0"
                                                    title="Télécharger le reçu de paiement format A5"
                                                >
                                                    <span>🖨️</span>
                                                    <span>Reçu A5</span>
                                                </a>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* COLONNE DROITE : ORDONNANCES MÉDICALES DÉLIVRÉES (FORMAT A5) */}
                        <div className="p-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex flex-col justify-between transition-colors duration-200">
                            <div>
                                <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                                    <div>
                                        <h3 className="text-base font-black text-[#0f4c5c] dark:text-cyan-300">
                                            Ordonnances Médicales ({patient.prescriptions?.length || 0})
                                        </h3>
                                        <p className="text-xs text-slate-400 dark:text-slate-500">
                                            Historique et réimpression des ordonnances format A5.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowPrescriptionModal(true)}
                                        className="text-xs font-bold text-[#2a9d8f] hover:underline"
                                    >
                                        + Nouvelle Ordonnance
                                    </button>
                                </div>

                                <div className="mt-4 space-y-2.5 max-h-72 overflow-y-auto pr-1">
                                    {(!patient.prescriptions || patient.prescriptions.length === 0) ? (
                                        <div className="py-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                            Aucune ordonnance rédigée pour le moment.
                                        </div>
                                    ) : (
                                        patient.prescriptions.map((pr) => (
                                            <div
                                                key={pr.id}
                                                className="p-3.5 rounded-2xl bg-[#f8fafc] dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 text-xs hover:bg-slate-50 dark:hover:bg-slate-800/80 transition-colors"
                                            >
                                                <div>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-extrabold text-slate-900 dark:text-white">
                                                            Ordonnance du {new Date(pr.prescribed_at).toLocaleDateString('fr-FR')}
                                                        </span>
                                                        <span className="text-[10px] bg-slate-200 dark:bg-slate-700 px-2 py-0.5 rounded-full font-bold text-slate-700 dark:text-slate-300">
                                                            {pr.items?.length || 0} médicament(s)
                                                        </span>
                                                    </div>
                                                    <p className="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1">
                                                        {pr.items?.map((it) => it.name).join(', ')}
                                                    </p>
                                                </div>

                                                <a
                                                    href={route('pdf.prescription', pr.id)}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-[#0f4c5c] text-slate-700 dark:text-slate-200 hover:text-white dark:hover:text-white border border-slate-200 dark:border-slate-700 font-bold text-[11px] transition shadow-xs flex items-center gap-1.5 shrink-0"
                                                    title="Imprimer ou rééditer l'ordonnance format A5"
                                                >
                                                    <span>🖨️</span>
                                                    <span>PDF A5</span>
                                                </a>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* BLOC ADMINISTRATIF DU PATIENT (CIN, Mutuelle, Coordonnées) */}
                    <div className="p-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm transition-colors duration-200">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 mb-4">
                            <h3 className="text-sm font-black text-[#0f4c5c] dark:text-cyan-300">
                                Informations Administratives Complémentaires
                            </h3>
                            <button
                                type="button"
                                onClick={() => setShowEditModal(true)}
                                className="text-xs font-bold text-[#2a9d8f] hover:underline"
                            >
                                Modifier ces données
                            </button>
                        </div>

                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                            <div>
                                <span className="text-slate-400 dark:text-slate-500 font-medium block">N° CIN :</span>
                                <span className="font-mono font-bold text-slate-900 dark:text-white">{patient.cin || 'Non renseigné'}</span>
                            </div>
                            <div>
                                <span className="text-slate-400 dark:text-slate-500 font-medium block">Organisme Mutuelle :</span>
                                <span className="font-bold text-slate-900 dark:text-white uppercase">
                                    {patient.insurance_type === 'none' ? 'Sans couverture' : patient.insurance_type}
                                </span>
                            </div>
                            <div>
                                <span className="text-slate-400 dark:text-slate-500 font-medium block">N° Immatriculation :</span>
                                <span className="font-mono font-bold text-slate-900 dark:text-white">{patient.insurance_number || '—'}</span>
                            </div>
                            <div>
                                <span className="text-slate-400 dark:text-slate-500 font-medium block">Téléphone de contact :</span>
                                <span className="font-bold text-slate-900 dark:text-white">{patient.phone || '—'}</span>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* MODALE DU MENU DENTAIRE POPOVER / ACTE SUR UNE DENT */}
            <ToothActionModal
                show={showToothModal}
                onClose={() => {
                    setShowToothModal(false);
                    setSelectedTooth(null);
                }}
                patient={patient}
                toothNumber={selectedTooth}
                currentStatus={selectedTooth ? patient.teeth_status_map?.[selectedTooth] : null}
                toothActs={
                    selectedTooth
                        ? (patient.dental_acts || []).filter((act) => act.tooth_number === selectedTooth)
                        : []
                }
                user={user}
            />

            {/* MODALE DE NOUVELLE ORDONNANCE MÉDICALE */}
            <PrescriptionModal
                show={showPrescriptionModal}
                onClose={() => setShowPrescriptionModal(false)}
                patient={patient}
                medications={medications}
            />

            {/* MODALE D'ENCAISSEMENT RAPIDE D'UN RÈGLEMENT */}
            <QuickPatientPaymentModal
                show={showPaymentModal}
                onClose={() => setShowPaymentModal(false)}
                patient={patient}
            />

            {/* MODALE DE MODIFICATION DU DOSSIER ADMINISTRATIF */}
            <Modal show={showEditModal} onClose={() => setShowEditModal(false)} maxWidth="2xl">
                <form onSubmit={handleUpdate} className="p-6 sm:p-8 bg-white dark:bg-slate-900 border dark:border-slate-800 text-slate-800 dark:text-slate-100 rounded-3xl transition-colors duration-200">
                    <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <h2 className="text-lg font-black text-[#0f4c5c] dark:text-cyan-300">
                            Modifier la Fiche Administrative de {patient.full_name}
                        </h2>
                        <button type="button" onClick={() => setShowEditModal(false)} className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                            ✕
                        </button>
                    </div>

                    <div className="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Prénom *</label>
                            <input
                                type="text"
                                required
                                value={data.first_name}
                                onChange={(e) => setData('first_name', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nom *</label>
                            <input
                                type="text"
                                required
                                value={data.last_name}
                                onChange={(e) => setData('last_name', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">CIN</label>
                            <input
                                type="text"
                                value={data.cin}
                                onChange={(e) => setData('cin', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Téléphone</label>
                            <input
                                type="text"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Date de naissance</label>
                            <input
                                type="date"
                                value={data.birth_date}
                                onChange={(e) => setData('birth_date', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Couverture Médicale</label>
                            <select
                                value={data.insurance_type}
                                onChange={(e) => setData('insurance_type', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            >
                                <option value="none">Sans couverture</option>
                                <option value="cnss">CNSS</option>
                                <option value="cnops">CNOPS</option>
                                <option value="private">Assurance Privée</option>
                            </select>
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">N° d'immatriculation Mutuelle</label>
                            <input
                                type="text"
                                value={data.insurance_number}
                                onChange={(e) => setData('insurance_number', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Email</label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Allergies connues</label>
                            <input
                                type="text"
                                value={data.allergies}
                                onChange={(e) => setData('allergies', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                placeholder="Pénicilline, Latex, Anesthésiques locaux..."
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Antécédents médicaux</label>
                            <textarea
                                rows="2"
                                value={data.medical_history}
                                onChange={(e) => setData('medical_history', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                placeholder="Diabète, cardiopathie, prise d'anticoagulants..."
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Adresse postale</label>
                            <input
                                type="text"
                                value={data.address}
                                onChange={(e) => setData('address', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>
                    </div>

                    <div className="mt-6 flex justify-end gap-2.5 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <button
                            type="button"
                            onClick={() => setShowEditModal(false)}
                            className="px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#0a3540] dark:bg-[#146c82] dark:hover:bg-[#0f4c5c] text-white font-bold text-xs shadow-md transition"
                        >
                            {processing ? 'Sauvegarde...' : 'Sauvegarder Fiche'}
                        </button>
                    </div>
                </form>
            </Modal>

            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={upgradeModalData}
            />
        </AuthenticatedLayout>
    );
}

function emptyString(str) {
    return !str || str.trim() === '';
}
