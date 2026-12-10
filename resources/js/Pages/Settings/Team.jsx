import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Modal from '@/Components/Modal';
import UpgradeModal from '@/Components/UpgradeModal';
import useTranslation from '@/Hooks/useTranslation';
import { Head, useForm, router } from '@inertiajs/react';

export default function TeamIndex({ auth, members = [], quota = {} }) {
    const { t } = useTranslation();
    const user = auth.user;
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [editingMember, setEditingMember] = useState(null);
    const [showUpgradeModal, setShowUpgradeModal] = useState(false);
    const [upgradeModalData, setUpgradeModalData] = useState(null);

    // Formulaire de création d'une assistante
    const createForm = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        permissions: {
            manage_appointments: true,
            manage_patients: true,
            manage_waiting_room: true,
            record_payments: true,
            view_daily_cash: true,
            view_global_revenue: false,
            view_clinical_notes: false,
            can_view_accounting: false,
            can_manage_stock: false,
        },
    });

    // Formulaire d'édition des permissions
    const editForm = useForm({
        is_active: true,
        permissions: {},
    });

    const permissionsConfig = [
        {
            key: 'manage_appointments',
            title: 'Agenda & Prise de Rendez-vous',
            desc: 'Créer, déplacer, modifier et annuler des rendez-vous dans l\'agenda du cabinet.',
            icon: '📅',
            recommended: true,
        },
        {
            key: 'manage_patients',
            title: 'Fiches Administratives Patients',
            desc: 'Créer et mettre à jour les coordonnées des patients (interdiction stricte de supprimer un dossier).',
            icon: '👥',
            recommended: true,
        },
        {
            key: 'manage_waiting_room',
            title: 'Salle d\'Attente & File Interactive',
            desc: 'Faire avancer les patients (Salle d\'attente -> Au fauteuil -> Terminé) et gérer les temps d\'attente.',
            icon: '⏱️',
            recommended: true,
        },
        {
            key: 'record_payments',
            title: 'Encaissements & Règlements',
            desc: 'Enregistrer les règlements des patients (Espèces, Carte, Chèque, Virement) et imprimer les reçus.',
            icon: '💳',
            recommended: true,
        },
        {
            key: 'view_daily_cash',
            title: 'Journal de Caisse du Jour',
            desc: 'Consulter la clôture journalière et la ventilation de caisse pour vérification du tiroir et du TPE.',
            icon: '📊',
            recommended: true,
        },
        {
            key: 'view_global_revenue',
            title: 'Chiffre d\'Affaires Global & Statistiques',
            desc: 'Visualiser le CA global mensuel / annuel du cabinet et les statistiques de rentabilité.',
            icon: '🔒',
            recommended: false,
            warning: 'Donnée financière confidentielle du cabinet',
        },
        {
            key: 'view_clinical_notes',
            title: 'Odontogramme & Plan de Traitement (Lecture Seule)',
            desc: 'Consulter l\'odontogramme et les soins prévus (interdiction stricte d\'ajouter, modifier ou supprimer un acte ou une ordonnance).',
            icon: '🦷',
            recommended: false,
            warning: 'Dossier clinique médical',
        },
        {
            key: 'can_view_accounting',
            title: 'Comptabilité — Saisie de Caisse Uniquement',
            desc: 'Accéder au Journal de Caisse Journalier et saisir les sorties d\'espèces (sans accès aux bénéfices globaux ni aux exports comptables).',
            icon: '💰',
            recommended: false,
            warning: 'Accès financier restreint à la caisse',
        },
        {
            key: 'can_manage_stock',
            title: 'Gestion de Stock & Consommables',
            desc: 'Consulter l\'inventaire, enregistrer les entrées/sorties rapides (-1) et suivre les alertes de stock bas et péremption.',
            icon: '📦',
            recommended: true,
        },
    ];

    const generatePassword = () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%';
        let pass = '';
        for (let i = 0; i < 10; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        createForm.setData('password', pass);
    };

    const handleOpenCreate = () => {
        if (!quota.can_add_member) {
            setUpgradeModalData({
                title: quota.is_free
                    ? 'Débloquez les Comptes Assistantes avec DentiCare Pro'
                    : 'Passez au Forfait Clinic pour une Équipe Illimitée',
                message: quota.is_free
                    ? 'Le forfait Gratuit est limité au dentiste seul (0 assistante). La formule Pro vous permet d\'intégrer immédiatement votre assistante.'
                    : 'La limite de 2 utilisateurs actifs de votre forfait Pro est atteinte. La formule Clinic vous permet d\'ajouter plusieurs dentistes et assistantes.',
                recommended_plan: quota.is_free ? 'pro' : 'clinic',
            });
            setShowUpgradeModal(true);
            return;
        }

        createForm.reset();
        setShowCreateModal(true);
    };

    const handleCreateSubmit = (e) => {
        e.preventDefault();
        createForm.post(route('team.store'), {
            preserveScroll: true,
            onSuccess: () => {
                setShowCreateModal(false);
                createForm.reset();
            },
        });
    };

    const handleOpenEdit = (member) => {
        setEditingMember(member);
        editForm.setData({
            is_active: member.is_active,
            permissions: {
                ...quota.default_permissions,
                ...(member.permissions || {}),
            },
        });
    };

    const handleEditSubmit = (e) => {
        e.preventDefault();
        if (!editingMember) return;

        editForm.patch(route('team.permissions', editingMember.id), {
            preserveScroll: true,
            onSuccess: () => {
                setEditingMember(null);
            },
        });
    };

    const handleToggleActiveQuick = (member) => {
        router.patch(route('team.permissions', member.id), {
            is_active: !member.is_active,
        }, {
            preserveScroll: true,
        });
    };

    const handleDeleteMember = (member) => {
        if (confirm(`Confirmez-vous la suppression définitive du compte de « ${member.name} » ?`)) {
            router.delete(route('team.destroy', member.id), {
                preserveScroll: true,
            });
        }
    };

    const applyPreset = (presetType) => {
        if (presetType === 'standard') {
            createForm.setData('permissions', {
                manage_appointments: true,
                manage_patients: true,
                manage_waiting_room: true,
                record_payments: true,
                view_daily_cash: true,
                view_global_revenue: false,
                view_clinical_notes: false,
            });
        } else if (presetType === 'reception') {
            createForm.setData('permissions', {
                manage_appointments: true,
                manage_patients: true,
                manage_waiting_room: true,
                record_payments: false,
                view_daily_cash: false,
                view_global_revenue: false,
                view_clinical_notes: false,
            });
        } else if (presetType === 'full') {
            createForm.setData('permissions', {
                manage_appointments: true,
                manage_patients: true,
                manage_waiting_room: true,
                record_payments: true,
                view_daily_cash: true,
                view_global_revenue: true,
                view_clinical_notes: true,
            });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title={t("Gestion de l'Équipe & Permissions - DentiCare")} />

            <div className="space-y-6">
                {/* Header */}
                <div className="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4 transition-colors duration-200">
                    <div>
                        <div className="flex items-center gap-2">
                            <span className="text-[11px] font-black uppercase tracking-wider text-[#2a9d8f] bg-[#2a9d8f]/10 dark:bg-[#2a9d8f]/20 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20 dark:border-[#2a9d8f]/40">
                                {t('Paramètres & Organisation')}
                            </span>
                            <span className="text-xs text-slate-400 dark:text-slate-600">•</span>
                            <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">{auth?.cabinet?.name || 'Cabinet DentiCare'}</span>
                        </div>
                        <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-white mt-1">
                            {t("Gestion de l'Équipe & Permissions")}
                        </h1>
                        <p className="text-xs text-slate-400 dark:text-slate-400 mt-0.5">
                            {t('Créez les accès de vos assistantes dentaires et attribuez des droits sécurisés adaptés à votre pratique.')}
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={handleOpenCreate}
                        className="px-5 py-2.5 rounded-2xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2 self-start md:self-auto"
                    >
                        <span>{t('+ Ajouter une Assistante')}</span>
                    </button>
                </div>

                {/* BANDEAU QUOTA DU PLAN & ALERTES FREEMIUM / PRO */}
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm p-6 transition-colors duration-200">
                    <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        <div className="flex items-start sm:items-center gap-4">
                            <div className="w-12 h-12 rounded-2xl bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-[#2a9d8f] flex items-center justify-center font-black text-2xl shrink-0">
                                👥
                            </div>
                            <div>
                                <div className="flex items-center gap-2 flex-wrap">
                                    <span className="text-sm font-black text-slate-900 dark:text-white">
                                        {t('Formule actuelle :')}
                                    </span>
                                    <span className={`px-2.5 py-0.5 rounded-full text-xs font-black uppercase tracking-wider border ${quota.is_clinic
                                        ? 'bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800'
                                        : quota.is_pro
                                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'
                                        }`}>
                                        {t('Forfait :plan', { plan: quota.plan?.toUpperCase() })}
                                    </span>
                                </div>
                                <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    {quota.is_free && '1 praticien uniquement'}
                                    {quota.is_pro && '2 utilisateurs max'}
                                    {quota.is_clinic && t('Illimité')}
                                </p>
                            </div>
                        </div>

                        {/* Jauge d'utilisation */}
                        <div className="flex flex-col sm:flex-row sm:items-center gap-4 lg:min-w-[320px]">
                            <div className="flex-1">
                                <div className="flex justify-between text-xs font-bold mb-1.5">
                                    <span className="text-slate-600 dark:text-slate-300">{t('Utilisateurs actifs :')}</span>
                                    <span className="font-mono text-[#0f4c5c] dark:text-[#2a9d8f] font-black">
                                        {quota.active_users_count} / {quota.max_users ? quota.max_users : '∞'}
                                    </span>
                                </div>
                                <div className="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2.5 overflow-hidden">
                                    <div
                                        className={`h-2.5 rounded-full transition-all duration-500 ${!quota.can_add_member && !quota.is_clinic
                                            ? 'bg-amber-500'
                                            : 'bg-[#2a9d8f]'
                                            }`}
                                        style={{
                                            width: quota.max_users
                                                ? `${Math.min(100, (quota.active_users_count / quota.max_users) * 100)}%`
                                                : '35%',
                                        }}
                                    />
                                </div>
                            </div>

                            {!quota.can_add_member && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setUpgradeModalData({
                                            title: quota.is_free ? 'Passez à DentiCare Pro' : 'Passez à DentiCare Clinic',
                                            message: quota.is_free
                                                ? 'Débloquez l\'accès de votre assistante dentaire et les dossiers patients illimités.'
                                                : 'Basculez sur la formule Clinic multi-praticiens avec assistantes illimitées.',
                                            recommended_plan: quota.is_free ? 'pro' : 'clinic',
                                        });
                                        setShowUpgradeModal(true);
                                    }}
                                    className="px-4 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-bold text-xs shadow-md transition whitespace-nowrap"
                                >
                                    Passer au forfait supérieur ↗
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Alerte spécifique Plan Free */}
                    {quota.is_free && (
                        <div className="mt-4 p-3.5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-center justify-between gap-3 text-xs text-amber-900 dark:text-amber-200">
                            <div className="flex items-center gap-2">
                                <span className="text-base">⚠️</span>
                                <span>
                                    <strong>Plan DentiCare Gratuit :</strong> Vous travaillez en mode solo. Pour inviter votre assistante et synchroniser vos agendas en temps réel, activez la formule Pro.
                                </span>
                            </div>
                            <button
                                type="button"
                                onClick={() => {
                                    setUpgradeModalData({
                                        title: 'Activer DentiCare Pro',
                                        message: 'Intégrez votre assistante dentaire, attribuez des permissions sur-mesure et suivez vos encaissements quotidiens.',
                                        recommended_plan: 'pro',
                                    });
                                    setShowUpgradeModal(true);
                                }}
                                className="font-black text-amber-700 dark:text-amber-300 underline hover:no-underline whitespace-nowrap"
                            >
                                En savoir plus →
                            </button>
                        </div>
                    )}
                </div>

                {/* LISTE DES MEMBRES DE L'ÉQUIPE */}
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-200">
                    <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                {t("Membres de l'Équipe (:count)", { count: members.length })}
                            </h2>
                            <p className="text-xs text-slate-400 dark:text-slate-400">
                                {t('Liste des utilisateurs actifs et suspendus rattachés à votre cabinet.')}
                            </p>
                        </div>
                    </div>

                    <div className="divide-y divide-slate-100 dark:divide-slate-800">
                        {members.map((member) => {
                            const isDentist = member.role === 'dentist';
                            const activePermissionsCount = member.permissions
                                ? Object.values(member.permissions).filter(Boolean).length
                                : 0;

                            return (
                                <div
                                    key={member.id}
                                    className="p-5 hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                                >
                                    {/* Infos Profil */}
                                    <div className="flex items-center gap-4">
                                        <div className={`w-12 h-12 rounded-2xl flex items-center justify-center font-black text-lg shrink-0 shadow-xs ${isDentist
                                            ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white'
                                            : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800'
                                            }`}>
                                            {isDentist ? '🩺' : '👩‍⚕️'}
                                        </div>

                                        <div>
                                            <div className="flex items-center gap-2 flex-wrap">
                                                <h3 className="font-extrabold text-sm text-slate-900 dark:text-white">
                                                    {member.name}
                                                </h3>

                                                {/* Badge Rôle */}
                                                <span className={`text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full border ${isDentist
                                                    ? 'bg-teal-50 dark:bg-teal-950/60 text-[#0f4c5c] dark:text-teal-300 border-teal-200 dark:border-teal-800'
                                                    : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800'
                                                    }`}>
                                                    {isDentist ? t('Chirurgien-Dentiste') : t('Assistante Dentaire')}
                                                </span>

                                                {/* Badge Statut */}
                                                <span className={`inline-flex items-center gap-1.5 text-[10px] font-bold px-2 py-0.5 rounded-full border ${member.is_active
                                                    ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700'
                                                    }`}>
                                                    <span className={`w-1.5 h-1.5 rounded-full ${member.is_active ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'}`} />
                                                    <span>{member.is_active ? t('Compte Actif') : t('Compte Suspendu')}</span>
                                                </span>
                                            </div>

                                            <div className="flex items-center gap-3 text-xs text-slate-400 dark:text-slate-400 mt-1 flex-wrap">
                                                <span>✉️ {member.email}</span>
                                                {member.phone && <span>📞 {member.phone}</span>}
                                                <span>📅 Ajouté le {member.created_at}</span>
                                            </div>
                                        </div>
                                    </div>

                                    {/* Permissions & Actions */}
                                    <div className="flex items-center gap-3 flex-wrap justify-between lg:justify-end">
                                        {/* Synthèse des permissions */}
                                        {isDentist ? (
                                            <span className="text-xs font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-3 py-1.5 rounded-xl">
                                                🔑 {t('Accès Total (Praticien Propriétaire)')}
                                            </span>
                                        ) : (
                                            <div className="flex items-center gap-2">
                                                <span className="text-xs font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-3 py-1.5 rounded-xl">
                                                    🛡️ {activePermissionsCount} / {permissionsConfig.length} {t('droits accordés')}
                                                </span>

                                                <button
                                                    type="button"
                                                    onClick={() => handleOpenEdit(member)}
                                                    className="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs transition"
                                                >
                                                    ⚙️ {t('Configurer les droits')}
                                                </button>
                                            </div>
                                        )}

                                        {/* Switch Activer/Désactiver pour assistante */}
                                        {!isDentist && (
                                            <div className="flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() => handleToggleActiveQuick(member)}
                                                    className={`px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 ${member.is_active
                                                        ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-100'
                                                        : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100'
                                                        }`}
                                                >
                                                    <span>{member.is_active ? `⏸️ ${t('Suspendre')}` : `▶️ ${t('Réactiver')}`}</span>
                                                </button>

                                                <button
                                                    type="button"
                                                    onClick={() => handleDeleteMember(member)}
                                                    title="Supprimer définitivement ce compte assistante"
                                                    className="w-8 h-8 rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 flex items-center justify-center transition"
                                                >
                                                    🗑️
                                                </button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>

            {/* MODALE D'AJOUT D'UNE ASSISTANTE */}
            <Modal show={showCreateModal} onClose={() => setShowCreateModal(false)} maxWidth="2xl">
                <form onSubmit={handleCreateSubmit} className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl">
                    {/* Header */}
                    <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div className="flex items-center gap-3">
                            <div className="w-11 h-11 rounded-2xl bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/20 text-[#0f4c5c] dark:text-[#2a9d8f] flex items-center justify-center font-black text-xl shadow-xs">
                                👩‍⚕️
                            </div>
                            <div>
                                <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                    {t('Ajouter une Assistante Dentaire')}
                                </h2>
                                <p className="text-xs text-slate-400">
                                    {t("Créez ses identifiants et personnalisez ses autorisations d'accès.")}
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            onClick={() => setShowCreateModal(false)}
                            className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 w-8 h-8 rounded-full flex items-center justify-center bg-slate-100 dark:bg-slate-800"
                        >
                            ✕
                        </button>
                    </div>

                    <div className="mt-5 space-y-4 max-h-[70vh] overflow-y-auto pe-1">
                        {/* Identité */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    {t('Nom & Prénom *')}
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={createForm.data.name}
                                    onChange={(e) => createForm.setData('name', e.target.value)}
                                    placeholder="Ex: Imane Mansouri"
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                />
                                {createForm.errors.name && (
                                    <p className="text-rose-500 text-[11px] mt-1">{createForm.errors.name}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Adresse Email *
                                </label>
                                <input
                                    type="email"
                                    required
                                    value={createForm.data.email}
                                    onChange={(e) => createForm.setData('email', e.target.value)}
                                    placeholder="assistante@cabinet.ma"
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                />
                                {createForm.errors.email && (
                                    <p className="text-rose-500 text-[11px] mt-1">{createForm.errors.email}</p>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Téléphone (Optionnel)
                                </label>
                                <input
                                    type="tel"
                                    value={createForm.data.phone}
                                    onChange={(e) => createForm.setData('phone', e.target.value)}
                                    placeholder="06 12 34 56 78"
                                    className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                />
                            </div>

                            <div>
                                <div className="flex items-center justify-between mb-1">
                                    <label className="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        Mot de passe initial *
                                    </label>
                                    <button
                                        type="button"
                                        onClick={generatePassword}
                                        className="text-[11px] font-bold text-[#2a9d8f] hover:underline"
                                    >
                                        Générer ⚡
                                    </button>
                                </div>
                                <input
                                    type="text"
                                    required
                                    value={createForm.data.password}
                                    onChange={(e) => createForm.setData('password', e.target.value)}
                                    placeholder="••••••••••••"
                                    className="w-full text-xs font-mono rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                                />
                                {createForm.errors.password && (
                                    <p className="text-rose-500 text-[11px] mt-1">{createForm.errors.password}</p>
                                )}
                            </div>
                        </div>

                        {/* Modèles rapides de permissions */}
                        <div className="pt-2">
                            <div className="flex items-center justify-between mb-2">
                                <label className="block text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Modèles de droits recommandés :
                                </label>
                                <div className="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        onClick={() => applyPreset('standard')}
                                        className="px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-[#0f4c5c] dark:text-teal-300 border border-teal-200 dark:border-teal-800 text-[11px] font-bold"
                                    >
                                        Standard (Cabinet)
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => applyPreset('reception')}
                                        className="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] font-bold"
                                    >
                                        Accueil Seul
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Liste des 7 permissions granulaires */}
                        <div className="space-y-2.5">
                            {permissionsConfig.map((item) => {
                                const isChecked = Boolean(createForm.data.permissions[item.key]);
                                return (
                                    <label
                                        key={item.key}
                                        className={`p-3 rounded-2xl border transition-all flex items-start justify-between gap-3 cursor-pointer select-none ${isChecked
                                            ? 'bg-slate-50 dark:bg-slate-800/80 border-slate-300 dark:border-slate-700 shadow-xs'
                                            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:bg-slate-50/50'
                                            }`}
                                    >
                                        <div className="flex items-start gap-3">
                                            <span className="text-xl mt-0.5">{item.icon}</span>
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <span className="font-extrabold text-xs text-slate-900 dark:text-white">
                                                        {item.title}
                                                    </span>
                                                    {item.recommended && (
                                                        <span className="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.2 rounded-md">
                                                            Recommandé
                                                        </span>
                                                    )}
                                                    {item.warning && (
                                                        <span className="text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 px-2 py-0.2 rounded-md">
                                                            ⚠️ {item.warning}
                                                        </span>
                                                    )}
                                                </div>
                                                <p className="text-[11px] text-slate-400 dark:text-slate-400 mt-0.5 leading-snug">
                                                    {item.desc}
                                                </p>
                                            </div>
                                        </div>

                                        <input
                                            type="checkbox"
                                            checked={isChecked}
                                            onChange={(e) => {
                                                createForm.setData('permissions', {
                                                    ...createForm.data.permissions,
                                                    [item.key]: e.target.checked,
                                                });
                                            }}
                                            className="w-4 h-4 rounded text-[#0f4c5c] focus:ring-[#2a9d8f] border-slate-300 dark:border-slate-700 dark:bg-slate-800 mt-1"
                                        />
                                    </label>
                                );
                            })}
                        </div>
                    </div>

                    {/* Footer */}
                    <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setShowCreateModal(false)}
                            className="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition"
                        >
                            {t('Annuler')}
                        </button>
                        <button
                            type="submit"
                            disabled={createForm.processing}
                            className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                        >
                            {createForm.processing ? t('Création...') : t('Créer le compte assistante')}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* MODALE D'ÉDITION DES PERMISSIONS D'UNE ASSISTANTE */}
            {editingMember && (
                <Modal show={Boolean(editingMember)} onClose={() => setEditingMember(null)} maxWidth="2xl">
                    <form onSubmit={handleEditSubmit} className="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl">
                        <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div className="flex items-center gap-3">
                                <div className="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center font-black text-xl">
                                    🛡️
                                </div>
                                <div>
                                    <h2 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                        {t('Droits & Accès de :name', { name: editingMember.name })}
                                    </h2>
                                    <p className="text-xs text-slate-400">
                                        {editingMember.email} • {t('Assistante Dentaire')}
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                onClick={() => setEditingMember(null)}
                                className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 w-8 h-8 rounded-full flex items-center justify-center bg-slate-100 dark:bg-slate-800"
                            >
                                ✕
                            </button>
                        </div>

                        <div className="mt-5 space-y-4 max-h-[70vh] overflow-y-auto pe-1">
                            {/* Toggle Actif / Suspendu */}
                            <div className="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-center justify-between">
                                <div>
                                    <span className="font-extrabold text-xs text-slate-900 dark:text-white block">
                                        {t('Statut du compte utilisateur')}
                                    </span>
                                    <span className="text-[11px] text-slate-400">
                                        {editForm.data.is_active ? t('Compte Actif') : t('Compte Suspendu')}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    onClick={() => editForm.setData('is_active', !editForm.data.is_active)}
                                    className={`px-3 py-1.5 rounded-xl font-bold text-xs transition border ${editForm.data.is_active
                                        ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                        : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800'
                                        }`}
                                >
                                    {editForm.data.is_active ? `✓ ${t('Actif')}` : `⏸️ ${t('Suspendu')}`}
                                </button>
                            </div>

                            {/* Liste des permissions */}
                            <div className="space-y-2.5">
                                {permissionsConfig.map((item) => {
                                    const isChecked = Boolean(editForm.data.permissions?.[item.key]);
                                    return (
                                        <label
                                            key={item.key}
                                            className={`p-3 rounded-2xl border transition-all flex items-start justify-between gap-3 cursor-pointer select-none ${isChecked
                                                ? 'bg-slate-50 dark:bg-slate-800/80 border-slate-300 dark:border-slate-700 shadow-xs'
                                                : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:bg-slate-50/50'
                                                }`}
                                        >
                                            <div className="flex items-start gap-3">
                                                <span className="text-xl mt-0.5">{item.icon}</span>
                                                <div>
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-extrabold text-xs text-slate-900 dark:text-white">
                                                            {item.title}
                                                        </span>
                                                        {item.warning && (
                                                            <span className="text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 px-2 py-0.2 rounded-md">
                                                                ⚠️ {item.warning}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="text-[11px] text-slate-400 dark:text-slate-400 mt-0.5 leading-snug">
                                                        {item.desc}
                                                    </p>
                                                </div>
                                            </div>

                                            <input
                                                type="checkbox"
                                                checked={isChecked}
                                                onChange={(e) => {
                                                    editForm.setData('permissions', {
                                                        ...editForm.data.permissions,
                                                        [item.key]: e.target.checked,
                                                    });
                                                }}
                                                className="w-4 h-4 rounded text-[#0f4c5c] focus:ring-[#2a9d8f] border-slate-300 dark:border-slate-700 dark:bg-slate-800 mt-1"
                                            />
                                        </label>
                                    );
                                })}
                            </div>
                        </div>

                        {/* Footer */}
                        <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setEditingMember(null)}
                                className="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-bold text-xs transition"
                            >
                                {t('Annuler')}
                            </button>
                            <button
                                type="submit"
                                disabled={editForm.processing}
                                className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                            >
                                {editForm.processing ? t('Enregistrement...') : t('Enregistrer les modifications')}
                            </button>
                        </div>
                    </form>
                </Modal>
            )}

            {/* MODALE D'UPGRADE FORFAIT */}
            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={upgradeModalData}
            />
        </AuthenticatedLayout>
    );
}
