import { useState } from 'react';
import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';
import useTranslation from '@/Hooks/useTranslation';

export default function PrescriptionModal({
    show,
    onClose,
    patient,
    medications = [],
}) {
    const { t } = useTranslation();
    const [selectedTemplate, setSelectedTemplate] = useState(null);

    const defaultMedications = medications.length > 0 ? medications : [
        {
            name: 'Amoxicilline 1g',
            default_posology: '1 comprimé matin et soir (toutes les 12h) pendant 6 jours au cours des repas',
            category: 'Antibiotique',
        },
        {
            name: 'Birodogyl (Spiramycine / Métronidazole)',
            default_posology: '1 comprimé 2 à 3 fois par jour au cours des repas pendant 7 jours',
            category: 'Antibiotique',
        },
        {
            name: 'Ibuprofène 400mg',
            default_posology: '1 comprimé toutes les 8h au cours des repas si douleur (max 3/jour)',
            category: 'Anti-inflammatoire',
        },
        {
            name: 'Doliprane 1000mg',
            default_posology: '1 comprimé toutes les 6 heures en cas de douleur (max 3g/jour)',
            category: 'Antalgique',
        },
        {
            name: 'Codoliprane (Paracétamol / Codéine)',
            default_posology: '1 à 2 comprimés toutes les 6h si douleur aiguë non calmée par Doliprane',
            category: 'Antalgique',
        },
        {
            name: 'Eludril bain de bouche',
            default_posology: '1 bain de bouche pur ou dilué 3 fois par jour après brossage pendant 7 jours',
            category: 'Bain de bouche',
        },
    ];

    const templates = [
        {
            id: 'post_extraction',
            title: 'Protocole Post-Extraction',
            badge: 'bg-emerald-50 text-emerald-800 border-emerald-200',
            icon: '🦷',
            items: [
                {
                    name: 'Doliprane 1000mg',
                    posology: '1 comprimé toutes les 6 heures en cas de douleur (max 3g par jour)',
                },
                {
                    name: 'Ibuprofène 400mg',
                    posology: '1 comprimé toutes les 8 heures au cours des repas si œdème ou douleur persistante (3 jours)',
                },
                {
                    name: 'Eludril bain de bouche',
                    posology: '1 bain de bouche doux 3 fois par jour après brossage à débuter 24h après l\'intervention (7 jours)',
                },
            ],
            notes: 'Éviter les boissons très chaudes, ne pas cracher violemment, brossage doux de la zone opérée.',
        },
        {
            id: 'abces_dentaire',
            title: 'Abcès Dentaire / Infection Aiguë',
            badge: 'bg-red-50 text-red-800 border-red-200',
            icon: '🚨',
            items: [
                {
                    name: 'Amoxicilline 1g',
                    posology: '1 comprimé matin et soir (toutes les 12h) pendant 6 jours complets au cours des repas',
                },
                {
                    name: 'Doliprane 1000mg',
                    posology: '1 comprimé toutes les 6 heures si douleur sans dépasser 3 comprimés par jour',
                },
                {
                    name: 'Eludril bain de bouche',
                    posology: '1 bain de bouche 3 fois par jour après brossage pendant 7 jours',
                },
            ],
            notes: 'Poursuivre impérativement l\'antibiothérapie jusqu\'au bout même en cas d\'amélioration rapide.',
        },
    ];

    const { data, setData, post, processing, reset, errors } = useForm({
        prescribed_at: new Date().toISOString().split('T')[0],
        items: [
            {
                name: 'Amoxicilline 1g',
                posology: '1 comprimé matin et soir pendant 6 jours au cours des repas',
            },
            {
                name: 'Doliprane 1000mg',
                posology: '1 comprimé toutes les 6 heures en cas de douleur (max 3g/jour)',
            },
        ],
        notes: t('Traitement à débuter immédiatement.'),
    });

    const applyTemplate = (tpl) => {
        setSelectedTemplate(tpl.id);
        setData((prev) => ({
            ...prev,
            items: [...tpl.items],
            notes: tpl.notes,
        }));
    };

    const addMedication = (med) => {
        setData((prev) => ({
            ...prev,
            items: [
                ...prev.items,
                {
                    name: med.name,
                    posology: med.default_posology,
                },
            ],
        }));
    };

    const removeMedication = (index) => {
        setData((prev) => ({
            ...prev,
            items: prev.items.filter((_, i) => i !== index),
        }));
    };

    const updateItem = (index, field, value) => {
        const newItems = [...data.items];
        newItems[index][field] = value;
        setData('items', newItems);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('prescriptions.store', patient.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="2xl">
            <form onSubmit={handleSubmit} className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl">
                {/* Header */}
                <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                    <div className="flex items-center gap-3">
                        <div className="w-11 h-11 rounded-2xl bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-[#2a9d8f] flex items-center justify-center font-black text-xl shadow-xs">
                            💊
                        </div>
                        <div>
                            <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                {t('Nouvelle Ordonnance Médicale (Format A5)')}
                            </h2>
                            <p className="text-xs text-slate-400">
                                {t('Patient')} : {patient.full_name} • {t('Prescription conforme')}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 w-8 h-8 rounded-full flex items-center justify-center bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition"
                    >
                        ✕
                    </button>
                </div>

                <div className="mt-5 space-y-4">
                    {/* Modèles types d'ordonnances (1 clic) */}
                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            {t("Modèles types d'ordonnance rapide :")}
                        </label>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            {templates.map((tpl) => (
                                <button
                                    key={tpl.id}
                                    type="button"
                                    onClick={() => applyTemplate(tpl)}
                                    className={`p-3 rounded-2xl border text-start transition flex items-center justify-between ${
                                        selectedTemplate === tpl.id
                                            ? 'ring-2 ring-[#0f4c5c] dark:ring-[#2a9d8f] bg-slate-50 dark:bg-slate-800/80 border-slate-300 dark:border-slate-700 shadow-xs'
                                            : 'border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 bg-white dark:bg-slate-900'
                                    }`}
                                >
                                    <div className="flex items-center gap-2">
                                        <span className="text-lg">{tpl.icon}</span>
                                        <div>
                                            <span className="font-extrabold text-xs text-slate-900 dark:text-white block">
                                                {t(tpl.title)}
                                            </span>
                                            <span className="text-[10px] text-slate-400">
                                                {tpl.items.length} {t('médicaments pré-configurés')}
                                            </span>
                                        </div>
                                    </div>
                                    <span className="text-xs text-[#2a9d8f] font-bold">{t('Appliquer')} <span className="inline-block rtl:rotate-180">→</span></span>
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Catalogue des médicaments dentaires au Maroc (Ajout rapide en 1 clic) */}
                    <div>
                        <label className="block text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                            {t('Ajouter un médicament du catalogue national :')}
                        </label>
                        <div className="flex flex-wrap gap-1.5 max-h-24 overflow-y-auto p-1 bg-slate-50 dark:bg-slate-805 bg-slate-100/50 dark:bg-slate-800/60 rounded-2xl border border-slate-200/80 dark:border-slate-800">
                            {defaultMedications.map((m) => (
                                <button
                                    key={m.name}
                                    type="button"
                                    onClick={() => addMedication(m)}
                                    className="px-2.5 py-1 rounded-xl bg-white dark:bg-slate-800 hover:bg-[#0f4c5c] dark:hover:bg-[#146c82] text-slate-700 dark:text-slate-200 hover:text-white dark:hover:text-white border border-slate-200 dark:border-slate-700 text-[11px] font-bold transition shadow-xs flex items-center gap-1"
                                >
                                    <span>+</span>
                                    <span>{m.name}</span>
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Liste des médicaments prescrits */}
                    <div>
                        <div className="flex items-center justify-between mb-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {t("Médicaments prescrits sur l'ordonnance")} ({data.items.length}) *
                            </label>
                            <button
                                type="button"
                                onClick={() =>
                                    setData('items', [
                                        ...data.items,
                                        { name: '', posology: '' },
                                    ])
                                }
                                className="text-xs font-bold text-[#2a9d8f] hover:underline"
                            >
                                + {t('Ajouter une ligne')}
                            </button>
                        </div>

                        <div className="space-y-2.5 max-h-56 overflow-y-auto pe-1">
                            {data.items.map((item, idx) => (
                                <div
                                    key={idx}
                                    className="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/90 dark:border-slate-800 flex items-start gap-2.5"
                                >
                                    <span className="w-6 h-6 rounded-lg bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-[#2a9d8f] flex items-center justify-center font-bold text-xs shrink-0 mt-1">
                                        {idx + 1}
                                    </span>
                                    <div className="flex-1 space-y-2">
                                        <input
                                            type="text"
                                            required
                                            value={item.name}
                                            onChange={(e) => updateItem(idx, 'name', e.target.value)}
                                            placeholder={t('Nom du médicament & dosage (Ex: Amoxicilline 1g)')}
                                            className="w-full text-xs font-extrabold rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                        />
                                        <input
                                            type="text"
                                            required
                                            value={item.posology}
                                            onChange={(e) => updateItem(idx, 'posology', e.target.value)}
                                            placeholder={t('Posologie & durée (Ex: 1 cp matin et soir pendant 6 jours)')}
                                            className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => removeMedication(idx)}
                                        className="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 flex items-center justify-center transition shrink-0 mt-1"
                                        title={t('Retirer ce médicament')}
                                    >
                                        ✕
                                    </button>
                                </div>
                            ))}
                        </div>
                    </div>

                    {/* Recommandations & Date */}
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div className="sm:col-span-2">
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {t('Recommandations & Conseils')}
                            </label>
                            <input
                                type="text"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                placeholder={t('Conseils post-opératoires, précautions...')}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>

                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                {t('Date de prescription')}
                            </label>
                            <input
                                type="date"
                                required
                                value={data.prescribed_at}
                                onChange={(e) => setData('prescribed_at', e.target.value)}
                                className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                            />
                        </div>
                    </div>
                </div>

                {/* Footer */}
                <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition"
                    >
                        {t('Annuler')}
                    </button>
                    <button
                        type="submit"
                        disabled={processing || data.items.length === 0}
                        className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                    >
                        <span>🖨️ {t("Générer l'Ordonnance A5")}</span>
                    </button>
                </div>
            </form>
        </Modal>
    );
}

