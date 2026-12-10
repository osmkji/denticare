import { useState, useEffect, useRef } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import axios from 'axios';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

function formatDoctorName(name) {
    const clean = (name || '').trim().replace(/^(?:(?:docteur|dr\.?)\s+)+/iu, '');
    return `Dr. ${clean || 'Praticien Titulaire'}`;
}

function mixWithWhite(hex, weight = 0.08) {
    const clean = (hex || '').replace('#', '');
    if (clean.length !== 6) return '#f8fafc';
    const r = Math.round(parseInt(clean.slice(0, 2), 16) * weight + 255 * (1 - weight));
    const g = Math.round(parseInt(clean.slice(2, 4), 16) * weight + 255 * (1 - weight));
    const b = Math.round(parseInt(clean.slice(4, 6), 16) * weight + 255 * (1 - weight));
    if ([r, g, b].some(Number.isNaN)) return '#f8fafc';
    return `#${[r, g, b].map((v) => v.toString(16).padStart(2, '0')).join('')}`;
}

function getContrastColor(hex) {
    const clean = (hex || '').replace('#', '');
    if (clean.length !== 6) return '#ffffff';
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    if ([r, g, b].some(Number.isNaN)) return '#ffffff';
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return luminance > 0.65 ? '#0f172a' : '#ffffff';
}

const COLOR_PRESETS = [
    { name: 'DentiCare Océan', brand: '#0f4c5c', secondary: '#2a9d8f' },
    { name: 'Bleu Médical', brand: '#1e3a8a', secondary: '#0284c7' },
    { name: 'Émeraude Clinique', brand: '#065f46', secondary: '#10b981' },
    { name: 'Bordeaux Prestige', brand: '#7f1d1d', secondary: '#b45309' },
    { name: 'Anthracite & Or', brand: '#1e293b', secondary: '#d97706' },
];

const TEMPLATE_STYLES = [
    {
        id: 'classic',
        label: 'Classique',
        desc: 'Typographie serif médicale, double filet traditionnel.',
    },
    {
        id: 'modern',
        label: 'Moderne',
        desc: 'Bandeaux colorés dynamiques, cartes arrondies.',
    },
    {
        id: 'minimal',
        label: 'Minimaliste',
        desc: 'Épuré, lignes fines, mise en page aérée.',
    },
];

export default function Branding({ auth, cabinet, dentistName }) {
    const { flash } = usePage().props;
    const [activeTab, setActiveTab] = useState('prescription'); // 'prescription' | 'invoice' | 'card'
    const [logoPreviewUrl, setLogoPreviewUrl] = useState(cabinet.logo_url || null);
    const [stampPreviewUrl, setStampPreviewUrl] = useState(cabinet.stamp_signature_url || null);
    const [translatingArabic, setTranslatingArabic] = useState(false);
    const [translationError, setTranslationError] = useState(null);
    const [arabicAutoNotice, setArabicAutoNotice] = useState(Boolean(flash?.arabic_translated));

    const logoInputRef = useRef(null);
    const stampInputRef = useRef(null);
    const objectUrlsRef = useRef({ logo: null, stamp: null });

    const { data, setData, post, processing, errors, isDirty, recentlySuccessful } = useForm({
        name: cabinet.name || '',
        name_ar: cabinet.name_ar || '',
        specialty: cabinet.specialty || 'Chirurgien-Dentiste • Soins & Implantologie',
        specialty_ar: cabinet.specialty_ar || '',
        phone: cabinet.phone || '',
        address: cabinet.address || '',
        address_ar: cabinet.address_ar || '',
        city: cabinet.city || '',
        city_ar: cabinet.city_ar || '',
        email: cabinet.email || '',
        website: cabinet.website || '',
        inpe_number: cabinet.inpe_number || '',
        ice_number: cabinet.ice_number || '',
        brand_color: cabinet.brand_color || '#0f4c5c',
        secondary_color: cabinet.secondary_color || '#2a9d8f',
        document_footer: cabinet.document_footer || '',
        template_style: cabinet.template_style || 'modern',
        logo: null,
        stamp_signature: null,
        remove_logo: false,
        remove_stamp_signature: false,
    });

    // Synchroniser les URLs serveur et les traductions arabes après sauvegarde
    useEffect(() => {
        if (!data.logo && !data.remove_logo) {
            setLogoPreviewUrl(cabinet.logo_url || null);
        }
        if (!data.stamp_signature && !data.remove_stamp_signature) {
            setStampPreviewUrl(cabinet.stamp_signature_url || null);
        }
    }, [cabinet.logo_url, cabinet.stamp_signature_url]);

    useEffect(() => {
        setData((prev) => ({
            ...prev,
            name_ar: cabinet.name_ar || '',
            specialty_ar: cabinet.specialty_ar || '',
            address_ar: cabinet.address_ar || '',
            city_ar: cabinet.city_ar || '',
        }));
    }, [cabinet.name_ar, cabinet.specialty_ar, cabinet.address_ar, cabinet.city_ar]);

    useEffect(() => {
        if (flash?.arabic_translated) {
            setArabicAutoNotice(true);
        }
    }, [flash?.arabic_translated]);

    // Nettoyage mémoire des objectURLs
    useEffect(() => {
        return () => {
            if (objectUrlsRef.current.logo) URL.revokeObjectURL(objectUrlsRef.current.logo);
            if (objectUrlsRef.current.stamp) URL.revokeObjectURL(objectUrlsRef.current.stamp);
        };
    }, []);

    const handleFileChange = (field, e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        const key = field === 'logo' ? 'logo' : 'stamp';
        if (objectUrlsRef.current[key]) {
            URL.revokeObjectURL(objectUrlsRef.current[key]);
        }
        const url = URL.createObjectURL(file);
        objectUrlsRef.current[key] = url;

        if (field === 'logo') {
            setLogoPreviewUrl(url);
            setData((prev) => ({ ...prev, logo: file, remove_logo: false }));
        } else {
            setStampPreviewUrl(url);
            setData((prev) => ({ ...prev, stamp_signature: file, remove_stamp_signature: false }));
        }
    };

    const handleClearFile = (field) => {
        if (field === 'logo') {
            if (objectUrlsRef.current.logo) {
                URL.revokeObjectURL(objectUrlsRef.current.logo);
                objectUrlsRef.current.logo = null;
            }
            if (logoInputRef.current) logoInputRef.current.value = '';
            setLogoPreviewUrl(null);
            setData((prev) => ({ ...prev, logo: null, remove_logo: true }));
        } else {
            if (objectUrlsRef.current.stamp) {
                URL.revokeObjectURL(objectUrlsRef.current.stamp);
                objectUrlsRef.current.stamp = null;
            }
            if (stampInputRef.current) stampInputRef.current.value = '';
            setStampPreviewUrl(null);
            setData((prev) => ({ ...prev, stamp_signature: null, remove_stamp_signature: true }));
        }
    };

    const handleTranslateArabic = async () => {
        setTranslatingArabic(true);
        setTranslationError(null);

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await axios.post(
                route('settings.branding.translate'),
                {
                    name: data.name,
                    specialty: data.specialty,
                    address: data.address,
                    city: data.city,
                },
                {
                    headers: {
                        Accept: 'application/json',
                        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                    },
                }
            );

            if (res.data?.success && res.data?.translations) {
                const t = res.data.translations;
                setData((prev) => ({
                    ...prev,
                    name_ar: t.name_ar || '',
                    specialty_ar: t.specialty_ar || '',
                    address_ar: t.address_ar || '',
                    city_ar: t.city_ar || '',
                }));
                setArabicAutoNotice(true);
            } else {
                setTranslationError(res.data?.message || 'Impossible de générer la traduction arabe.');
            }
        } catch (err) {
            setTranslationError(
                err.response?.data?.message || 'Service de traduction IA temporairement indisponible.'
            );
        } finally {
            setTranslatingArabic(false);
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        setTranslationError(null);
        post(route('settings.branding.update'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => {
                if (logoInputRef.current) logoInputRef.current.value = '';
                if (stampInputRef.current) stampInputRef.current.value = '';
                setData((prev) => ({
                    ...prev,
                    logo: null,
                    stamp_signature: null,
                    remove_logo: false,
                    remove_stamp_signature: false,
                }));
                if (page?.props?.flash?.arabic_translated) {
                    setArabicAutoNotice(true);
                }
            },
        });
    };

    const cleanDoctorDisplayName = formatDoctorName(dentistName);
    const hasArabicPreview = Boolean(
        (data.name_ar || data.specialty_ar || data.address_ar || data.city_ar || '').trim()
    );

    const brandColor = /^#[0-9A-Fa-f]{6}$/.test(data.brand_color) ? data.brand_color : '#0f4c5c';
    const secondaryColor = /^#[0-9A-Fa-f]{6}$/.test(data.secondary_color) ? data.secondary_color : '#2a9d8f';
    const brandSoftBg = mixWithWhite(brandColor, 0.08);
    const secondarySoftBg = mixWithWhite(secondaryColor, 0.10);
    const contrastText = getContrastColor(brandColor);
    const style = data.template_style || 'modern';
    const isClassic = style === 'classic';
    const isMinimal = style === 'minimal';

    const previewFontClass = isClassic ? 'font-serif' : 'font-sans';

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs">
                            <Link
                                href={route('cabinet.settings')}
                                className="font-bold text-slate-500 dark:text-slate-400 hover:text-[#0f4c5c] dark:hover:text-[#2a9d8f] transition"
                            >
                                Paramètres
                            </Link>
                            <span className="text-slate-400">›</span>
                            <span className="font-bold uppercase tracking-wider text-[#0f4c5c] dark:text-[#2a9d8f] bg-[#0f4c5c]/10 dark:bg-[#2a9d8f]/15 px-2.5 py-0.5 rounded-full border border-[#0f4c5c]/20 dark:border-[#2a9d8f]/30">
                                Documents & Carte de Visite
                            </span>
                        </div>
                        <h1 className="text-2xl font-black text-slate-900 dark:text-white mt-1.5">
                            Personnalisation des Documents & Identité du Cabinet
                        </h1>
                        <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Configurez votre charte graphique, cachet, INPE/ICE et visualisez instantanément vos ordonnances, factures et cartes de visite.
                        </p>
                    </div>

                    <div className="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
                        <Link
                            href={route('cabinet.settings')}
                            className="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition"
                        >
                            ← Paramètres Cabinet
                        </Link>
                        <a
                            href={route('pdf.business-card')}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="px-4 py-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#21867a] text-white font-bold text-xs shadow-md transition flex items-center gap-2"
                        >
                            <span>🪪</span>
                            <span>Télécharger ma Carte de Visite (PDF)</span>
                        </a>
                    </div>
                </div>
            }
        >
            <Head title="Documents & Carte de Visite - DentiCare" />

            {(flash?.success || recentlySuccessful) && (
                <div className="mb-6 p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-center gap-2.5 shadow-sm">
                    <span className="text-base">✅</span>
                    <span>{flash?.success || 'Identité visuelle et modèles PDF enregistrés avec succès.'}</span>
                </div>
            )}

            <div className="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                {/* ==================== COLONNE GAUCHE : FORMULAIRE ==================== */}
                <form onSubmit={handleSubmit} className="xl:col-span-5 space-y-5">
                    {/* 1. IDENTITÉ VISUELLE & FICHIERS */}
                    <div className="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-5">
                        <div className="border-b border-slate-100 dark:border-slate-800 pb-3">
                            <h2 className="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                                <span>🎨</span>
                                <span>Logo, Cachet & Charte Graphique</span>
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Injectés automatiquement dans tous vos PDF (Ordonnances, Factures, Devis, Reçus).
                            </p>
                        </div>

                        {/* Upload Logo & Cachet */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {/* Logo */}
                            <div className="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex flex-col justify-between">
                                <div>
                                    <label className="block text-xs font-bold text-slate-800 dark:text-slate-200 mb-2">
                                        Logo du Cabinet
                                    </label>
                                    <div className="h-20 rounded-lg bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 flex items-center justify-center overflow-hidden p-2 mb-2.5">
                                        {logoPreviewUrl ? (
                                            <img src={logoPreviewUrl} alt="Logo" className="max-h-16 max-w-full object-contain" />
                                        ) : (
                                            <span className="text-[11px] text-slate-400 text-center">Aucun logo</span>
                                        )}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <label className="flex-1 cursor-pointer text-center py-1.5 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition">
                                        <span>Choisir PNG/JPG</span>
                                        <input
                                            ref={logoInputRef}
                                            type="file"
                                            accept="image/png,image/jpeg"
                                            onChange={(e) => handleFileChange('logo', e)}
                                            className="hidden"
                                        />
                                    </label>
                                    {logoPreviewUrl && (
                                        <button
                                            type="button"
                                            onClick={() => handleClearFile('logo')}
                                            className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-xs font-bold"
                                            title="Supprimer le logo"
                                        >
                                            ✕
                                        </button>
                                    )}
                                </div>
                                {errors.logo && <p className="text-rose-600 text-[11px] mt-1">{errors.logo}</p>}
                            </div>

                            {/* Cachet & Signature */}
                            <div className="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex flex-col justify-between">
                                <div>
                                    <label className="block text-xs font-bold text-slate-800 dark:text-slate-200 mb-2">
                                        Cachet & Signature
                                    </label>
                                    <div className="h-20 rounded-lg bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 flex items-center justify-center overflow-hidden p-2 mb-2.5">
                                        {stampPreviewUrl ? (
                                            <img src={stampPreviewUrl} alt="Cachet et signature" className="max-h-16 max-w-full object-contain" />
                                        ) : (
                                            <span className="text-[11px] text-slate-400 text-center">PNG transparent conseillé</span>
                                        )}
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    <label className="flex-1 cursor-pointer text-center py-1.5 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 transition">
                                        <span>Choisir PNG/JPG</span>
                                        <input
                                            ref={stampInputRef}
                                            type="file"
                                            accept="image/png,image/jpeg"
                                            onChange={(e) => handleFileChange('stamp_signature', e)}
                                            className="hidden"
                                        />
                                    </label>
                                    {stampPreviewUrl && (
                                        <button
                                            type="button"
                                            onClick={() => handleClearFile('stamp_signature')}
                                            className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-xs font-bold"
                                            title="Supprimer le cachet"
                                        >
                                            ✕
                                        </button>
                                    )}
                                </div>
                                {errors.stamp_signature && <p className="text-rose-600 text-[11px] mt-1">{errors.stamp_signature}</p>}
                            </div>
                        </div>

                        {/* Color Pickers */}
                        <div>
                            <div className="grid grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        Couleur Principale
                                    </label>
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="color"
                                            value={brandColor}
                                            onChange={(e) => setData('brand_color', e.target.value)}
                                            className="w-10 h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-transparent p-0.5"
                                        />
                                        <input
                                            type="text"
                                            value={data.brand_color}
                                            onChange={(e) => setData('brand_color', e.target.value)}
                                            maxLength={7}
                                            className="w-full text-xs font-mono uppercase rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                        />
                                    </div>
                                    {errors.brand_color && <p className="text-rose-600 text-[11px] mt-1">{errors.brand_color}</p>}
                                </div>

                                <div>
                                    <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                                        Couleur d'Accentuation
                                    </label>
                                    <div className="flex items-center gap-2">
                                        <input
                                            type="color"
                                            value={secondaryColor}
                                            onChange={(e) => setData('secondary_color', e.target.value)}
                                            className="w-10 h-10 rounded-lg border border-slate-300 dark:border-slate-700 cursor-pointer bg-transparent p-0.5"
                                        />
                                        <input
                                            type="text"
                                            value={data.secondary_color}
                                            onChange={(e) => setData('secondary_color', e.target.value)}
                                            maxLength={7}
                                            className="w-full text-xs font-mono uppercase rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                        />
                                    </div>
                                    {errors.secondary_color && <p className="text-rose-600 text-[11px] mt-1">{errors.secondary_color}</p>}
                                </div>
                            </div>

                            {/* Palettes suggérées */}
                            <div className="mt-3 flex items-center gap-2 flex-wrap">
                                <span className="text-[10px] font-bold uppercase text-slate-400">Palettes rapides :</span>
                                {COLOR_PRESETS.map((preset) => (
                                    <button
                                        key={preset.name}
                                        type="button"
                                        onClick={() => setData((prev) => ({
                                            ...prev,
                                            brand_color: preset.brand,
                                            secondary_color: preset.secondary,
                                        }))}
                                        title={preset.name}
                                        className="flex items-center gap-1 px-2 py-1 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:border-slate-400 text-[10px] font-semibold text-slate-600 dark:text-slate-300 transition"
                                    >
                                        <span className="w-3 h-3 rounded-full" style={{ backgroundColor: preset.brand }} />
                                        <span className="w-3 h-3 rounded-full" style={{ backgroundColor: preset.secondary }} />
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Sélecteur de Style */}
                        <div>
                            <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                                Style des Documents
                            </label>
                            <div className="grid grid-cols-3 gap-2.5">
                                {TEMPLATE_STYLES.map((item) => {
                                    const active = data.template_style === item.id;
                                    return (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() => setData('template_style', item.id)}
                                            className={`p-3 rounded-xl border text-left transition ${
                                                active
                                                    ? 'border-[#0f4c5c] dark:border-[#2a9d8f] bg-[#0f4c5c]/5 dark:bg-[#2a9d8f]/15 ring-2 ring-[#0f4c5c]/20'
                                                    : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 hover:border-slate-300'
                                            }`}
                                        >
                                            <div className="text-xs font-black text-slate-900 dark:text-white flex items-center justify-between">
                                                <span>{item.label}</span>
                                                {active && <span className="text-[#2a9d8f]">✓</span>}
                                            </div>
                                            <p className="text-[10px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">
                                                {item.desc}
                                            </p>
                                        </button>
                                    );
                                })}
                            </div>
                            {errors.template_style && <p className="text-rose-600 text-[11px] mt-1">{errors.template_style}</p>}
                        </div>
                    </div>

                    {/* 2. COORDONNÉES, IDENTIFIANTS LÉGAUX & PIED DE PAGE */}
                    <div className="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4">
                        <h2 className="text-base font-black text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2">
                            <span>🏥</span>
                            <span>Coordonnées & Mentions Légales</span>
                        </h2>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Nom du Cabinet *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                                {errors.name && <p className="text-rose-600 text-[11px] mt-1">{errors.name}</p>}
                            </div>

                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Spécialité / Sous-titre
                                </label>
                                <input
                                    type="text"
                                    value={data.specialty}
                                    onChange={(e) => setData('specialty', e.target.value)}
                                    placeholder="Ex : Chirurgien-Dentiste • Implantologie & Orthodontie"
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    N° INPE
                                </label>
                                <input
                                    type="text"
                                    value={data.inpe_number}
                                    onChange={(e) => setData('inpe_number', e.target.value)}
                                    placeholder="Ex : 041298765"
                                    className="w-full text-xs font-mono rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    N° ICE / Patente
                                </label>
                                <input
                                    type="text"
                                    value={data.ice_number}
                                    onChange={(e) => setData('ice_number', e.target.value)}
                                    placeholder="Ex : 001928374000051"
                                    className="w-full text-xs font-mono rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Téléphone
                                </label>
                                <input
                                    type="text"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                    placeholder="05 22 XX XX XX"
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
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
                                    placeholder="Casablanca, Rabat..."
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Adresse du Cabinet
                                </label>
                                <input
                                    type="text"
                                    value={data.address}
                                    onChange={(e) => setData('address', e.target.value)}
                                    placeholder="Boulevard d'Anfa, Résidence..."
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Email de contact
                                </label>
                                <input
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    placeholder="contact@cabinet.ma"
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                                {errors.email && <p className="text-rose-600 text-[11px] mt-1">{errors.email}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Site Web
                                </label>
                                <input
                                    type="text"
                                    value={data.website}
                                    onChange={(e) => setData('website', e.target.value)}
                                    placeholder="www.moncabinet.ma"
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>

                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                    Pied de page personnalisé (Horaires, mentions légales...)
                                </label>
                                <textarea
                                    rows={3}
                                    value={data.document_footer}
                                    onChange={(e) => setData('document_footer', e.target.value)}
                                    placeholder="Ouvert du Lundi au Samedi • Urgences : 06 XX XX XX XX • Parking disponible"
                                    className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                />
                            </div>
                        </div>

                        {/* Bloc Traduction Arabe Automatique (En-tête Bilingue) */}
                        <div className="mt-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/80 space-y-3">
                            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 className="text-xs font-black text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                                        <span>🇲🇦</span>
                                        <span>Version Arabe (En-tête Bilingue FR / AR)</span>
                                    </h3>
                                    <p className="text-[10px] text-slate-500 dark:text-slate-400">
                                        Générée automatiquement par IA à l'enregistrement ou à la demande.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={handleTranslateArabic}
                                    disabled={translatingArabic}
                                    className="px-3 py-1.5 rounded-lg bg-[#0f4c5c]/10 hover:bg-[#0f4c5c]/20 dark:bg-[#2a9d8f]/20 dark:hover:bg-[#2a9d8f]/30 text-[#0f4c5c] dark:text-[#2a9d8f] font-bold text-[11px] transition shrink-0 disabled:opacity-50"
                                >
                                    {translatingArabic ? 'Traduction IA...' : '✨ Traduire en arabe'}
                                </button>
                            </div>

                            {translationError && (
                                <p className="text-[11px] text-rose-600 dark:text-rose-400 font-medium">
                                    {translationError}
                                </p>
                            )}

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5" dir="rtl">
                                <div className="sm:col-span-2">
                                    <label className="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                        اسم العيادة (Nom arabe)
                                    </label>
                                    <input
                                        type="text"
                                        dir="rtl"
                                        value={data.name_ar}
                                        onChange={(e) => setData('name_ar', e.target.value)}
                                        placeholder="عيادة طب الأسنان..."
                                        className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                        التخصص (Spécialité arabe)
                                    </label>
                                    <input
                                        type="text"
                                        dir="rtl"
                                        value={data.specialty_ar}
                                        onChange={(e) => setData('specialty_ar', e.target.value)}
                                        placeholder="طبيب وجراح الأسنان..."
                                        className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                        العنوان (Adresse arabe)
                                    </label>
                                    <input
                                        type="text"
                                        dir="rtl"
                                        value={data.address_ar}
                                        onChange={(e) => setData('address_ar', e.target.value)}
                                        placeholder="شارع..."
                                        className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1">
                                        المدينة (Ville arabe)
                                    </label>
                                    <input
                                        type="text"
                                        dir="rtl"
                                        value={data.city_ar}
                                        onChange={(e) => setData('city_ar', e.target.value)}
                                        placeholder="الدار البيضاء..."
                                        className="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white"
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="pt-2 space-y-2">
                            <div className="flex items-center justify-between gap-3">
                                {isDirty ? (
                                    <span className="text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                        ● Modifications non enregistrées
                                    </span>
                                ) : (
                                    <span className="text-[11px] text-slate-400">
                                        À jour
                                    </span>
                                )}
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-6 py-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#21867a] text-white font-bold text-xs shadow-md transition disabled:opacity-50"
                                >
                                    {processing ? 'Enregistrement...' : 'Enregistrer la Personnalisation'}
                                </button>
                            </div>

                            {arabicAutoNotice && (
                                <div className="flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                                    <span>✨</span>
                                    <span>Traduction arabe générée automatiquement</span>
                                </div>
                            )}
                        </div>
                    </div>
                </form>

                {/* ==================== COLONNE DROITE : LIVE PREVIEW ==================== */}
                <div className="xl:col-span-7 xl:sticky xl:top-6 space-y-4">
                    <div className="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                        {/* Sélecteur d'onglets Live Preview + Bouton Télécharger Carte de Visite */}
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-xl">
                                <button
                                    type="button"
                                    onClick={() => setActiveTab('prescription')}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                        activeTab === 'prescription'
                                            ? 'bg-white dark:bg-slate-900 text-[#0f4c5c] dark:text-[#2a9d8f] shadow-xs'
                                            : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                                    }`}
                                >
                                    Aperçu Ordonnance
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setActiveTab('invoice')}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                        activeTab === 'invoice'
                                            ? 'bg-white dark:bg-slate-900 text-[#0f4c5c] dark:text-[#2a9d8f] shadow-xs'
                                            : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                                    }`}
                                >
                                    Aperçu Facture
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setActiveTab('card')}
                                    className={`px-3 py-1.5 rounded-lg text-xs font-bold transition ${
                                        activeTab === 'card'
                                            ? 'bg-white dark:bg-slate-900 text-[#0f4c5c] dark:text-[#2a9d8f] shadow-xs'
                                            : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                                    }`}
                                >
                                    Aperçu Carte de Visite
                                </button>
                            </div>

                            <a
                                href={route('pdf.business-card')}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 dark:bg-[#2a9d8f] hover:bg-slate-800 dark:hover:bg-[#21867a] text-white font-bold text-[11px] transition shrink-0"
                            >
                                <span>⬇</span>
                                <span>Télécharger ma Carte de Visite (PDF)</span>
                            </a>
                        </div>

                        {isDirty && (
                            <div className="mt-3 px-3 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/70 dark:border-amber-800/60 text-[11px] text-amber-800 dark:text-amber-300 flex items-center justify-between">
                                <span>Aperçu en direct de vos changements. Cliquez sur <strong>Enregistrer la Personnalisation</strong> pour mettre à jour vos PDF.</span>
                            </div>
                        )}

                        {/* Zone papier de prévisualisation */}
                        <div className="mt-4 p-4 sm:p-6 rounded-2xl bg-slate-100 dark:bg-slate-950/70 border border-slate-200 dark:border-slate-800 flex flex-col items-center">
                            {/* ==================== 1. APERÇU ORDONNANCE A5 ==================== */}
                            {activeTab === 'prescription' && (
                                <div className={`w-full max-w-[460px] bg-white text-slate-800 shadow-lg rounded-sm p-6 sm:p-7 min-h-[540px] flex flex-col justify-between ${previewFontClass}`}>
                                    <div>
                                        {/* En-tête dynamique bilingue (Bloc Gauche Arabe RTL | Logo | Bloc Droit Français) */}
                                        <div
                                            className={`pb-3 mb-4 ${isModernHeaderClass(style)}`}
                                            style={getHeaderStyle(style, brandColor, brandSoftBg)}
                                        >
                                            {hasArabicPreview ? (
                                                <div className="flex items-start justify-between gap-2.5">
                                                    {/* Bloc Gauche : Arabe RTL */}
                                                    <div dir="rtl" className="flex-1 text-right min-w-0">
                                                        {data.name_ar && (
                                                            <div className="text-xs font-bold leading-snug" style={{ color: brandColor }}>
                                                                {data.name_ar}
                                                            </div>
                                                        )}
                                                        {data.specialty_ar && (
                                                            <div className="text-[10px] font-bold leading-snug mt-0.5" style={{ color: secondaryColor }}>
                                                                {data.specialty_ar}
                                                            </div>
                                                        )}
                                                        <div className="text-[9px] text-slate-500 mt-0.5 leading-snug">
                                                            {[data.address_ar, data.city_ar].filter(Boolean).join(' • ')}
                                                            {(data.address_ar || data.city_ar) && <br />}
                                                            الهاتف : <span dir="ltr">{data.phone || '05 22 00 00 00'}</span>
                                                        </div>
                                                    </div>

                                                    {/* Logo centré */}
                                                    {logoPreviewUrl && (
                                                        <div className="shrink-0 self-center px-1">
                                                            <img src={logoPreviewUrl} alt="Logo" className="h-10 max-w-[75px] object-contain" />
                                                        </div>
                                                    )}

                                                    {/* Bloc Droit : Français & Praticien */}
                                                    <div className="flex-1 text-right min-w-0">
                                                        <div className="text-[11px] font-bold" style={{ color: brandColor }}>
                                                            {cleanDoctorDisplayName}
                                                        </div>
                                                        <div className="text-[10px] font-bold uppercase tracking-wide" style={{ color: brandColor }}>
                                                            {data.name || 'Nom du Cabinet'}
                                                        </div>
                                                        <div className="text-[9px] font-bold" style={{ color: secondaryColor }}>
                                                            {data.specialty || 'Chirurgien-Dentiste'}
                                                        </div>
                                                        <div className="text-[8.5px] text-slate-500 mt-0.5 leading-snug">
                                                            {[data.address || 'Adresse du cabinet', data.city].filter(Boolean).join(' • ')}
                                                            <br />
                                                            Tél : {data.phone || '05 22 00 00 00'}
                                                            {data.inpe_number && (
                                                                <div><strong>INPE :</strong> <span className="font-mono">{data.inpe_number}</span></div>
                                                            )}
                                                        </div>
                                                        <div className="text-[8.5px] font-bold mt-1" style={{ color: brandColor }}>
                                                            Le {new Date().toLocaleDateString('fr-FR')}
                                                        </div>
                                                    </div>
                                                </div>
                                            ) : (
                                                <div className="flex items-start justify-between gap-3">
                                                    <div className="flex items-start gap-2.5">
                                                        {logoPreviewUrl && (
                                                            <img src={logoPreviewUrl} alt="Logo" className="h-10 max-w-[90px] object-contain shrink-0" />
                                                        )}
                                                        <div>
                                                            <div className="text-xs font-bold uppercase tracking-wide" style={{ color: brandColor }}>
                                                                {data.name || 'Nom du Cabinet'}
                                                            </div>
                                                            <div className="text-[10px] font-bold" style={{ color: secondaryColor }}>
                                                                {data.specialty || 'Chirurgien-Dentiste'}
                                                            </div>
                                                            <div className="text-[9px] text-slate-500 mt-0.5 leading-snug">
                                                                {(data.address || 'Adresse du cabinet')} {data.city ? `• ${data.city}` : ''}
                                                                <br />
                                                                Tél : {data.phone || '05 22 00 00 00'}
                                                                {data.email ? ` • ${data.email}` : ''}
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div className="text-right shrink-0">
                                                        <div className="text-[11px] font-bold" style={{ color: brandColor }}>
                                                            {cleanDoctorDisplayName}
                                                        </div>
                                                        <div className="text-[9px] text-slate-500">
                                                            Chirurgien-Dentiste
                                                            {data.inpe_number && (
                                                                <div><strong>INPE :</strong> <span className="font-mono">{data.inpe_number}</span></div>
                                                            )}
                                                        </div>
                                                        <div className="text-[9px] font-bold mt-1" style={{ color: brandColor }}>
                                                            Le {new Date().toLocaleDateString('fr-FR')}
                                                        </div>
                                                    </div>
                                                </div>
                                            )}
                                        </div>

                                        {/* Patient */}
                                        <div
                                            className="px-3 py-2 mb-4 text-[10px]"
                                            style={getPatientBoxStyle(style, brandColor)}
                                        >
                                            <div className="flex justify-between font-bold">
                                                <span style={{ color: brandColor }}>M. Karim Benjelloun <span className="font-normal text-slate-500">(34 ans)</span></span>
                                                <span className="text-slate-600 font-mono">CIN : BE481920</span>
                                            </div>
                                        </div>

                                        {/* Titre Ordonnance */}
                                        <div className="mb-4 text-xs font-bold uppercase tracking-wider" style={getBannerStyle(style, brandColor, secondaryColor, contrastText)}>
                                            Ordonnance Médicale
                                        </div>

                                        {/* Médicaments exemple */}
                                        <div className="space-y-3 mb-6">
                                            {[
                                                { name: 'Amoxicilline 1g Comprimés', posology: '1 comprimé matin et soir pendant 6 jours au milieu des repas.' },
                                                { name: 'Doliprane 1000mg', posology: '1 comprimé toutes les 6 heures si douleur (max 3/jour).' },
                                                { name: 'Eludril Pro Bain de Bouche', posology: '1 bain de bouche 3 fois par jour après le brossage pendant 7 jours.' },
                                            ].map((med) => (
                                                <div key={med.name} className="pl-2.5" style={{ borderLeft: `3px solid ${secondaryColor}` }}>
                                                    <div className="text-[11px] font-bold text-slate-900">{med.name}</div>
                                                    <div className="text-[10px] text-slate-600">{med.posology}</div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    <div>
                                        {/* Cachet & signature en bas à droite */}
                                        <div className="flex justify-end mb-4">
                                            <div className="w-40 text-center">
                                                <div className="min-h-[48px] border-b border-dashed border-slate-300 flex items-center justify-center p-1">
                                                    {stampPreviewUrl && (
                                                        <img src={stampPreviewUrl} alt="Cachet et signature" className="max-h-12 max-w-full object-contain" />
                                                    )}
                                                </div>
                                                <div className="text-[8px] font-bold uppercase text-slate-500 mt-1">
                                                    Cachet & Signature du Praticien
                                                </div>
                                            </div>
                                        </div>

                                        {/* Pied de page */}
                                        <div className="pt-2 text-center text-[8px] text-slate-500" style={{ borderTop: `1px solid ${isClassic ? brandColor : '#e2e8f0'}` }}>
                                            {data.document_footer || `${data.name || 'Cabinet Dentaire'} • ${data.city || 'Maroc'} • Tél : ${data.phone || '—'}`}
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* ==================== 2. APERÇU FACTURE A4 ==================== */}
                            {activeTab === 'invoice' && (
                                <div className={`w-full max-w-[540px] bg-white text-slate-800 shadow-lg rounded-sm p-6 sm:p-7 min-h-[540px] flex flex-col justify-between ${previewFontClass}`}>
                                    <div>
                                        {/* En-tête avec Logo + ICE/INPE */}
                                        <div
                                            className={`pb-3 mb-4 ${isModernHeaderClass(style)}`}
                                            style={getHeaderStyle(style, brandColor, brandSoftBg)}
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex items-start gap-2.5">
                                                    {logoPreviewUrl && (
                                                        <img src={logoPreviewUrl} alt="Logo" className="h-11 max-w-[100px] object-contain shrink-0" />
                                                    )}
                                                    <div>
                                                        <div className="text-sm font-bold uppercase tracking-wide" style={{ color: brandColor }}>
                                                            {data.name || 'Nom du Cabinet'}
                                                        </div>
                                                        <div className="text-[10px] font-bold" style={{ color: secondaryColor }}>
                                                            {data.specialty || 'Chirurgien-Dentiste'}
                                                        </div>
                                                        <div className="text-[9px] text-slate-500 mt-0.5 leading-snug">
                                                            {(data.address || 'Adresse')} {data.city ? `• ${data.city}` : ''} • Tél : {data.phone || '—'}
                                                            {data.ice_number && (
                                                                <div><strong>ICE / Patente :</strong> <span className="font-mono">{data.ice_number}</span></div>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div className="text-right shrink-0">
                                                    <div className="text-xs font-bold" style={{ color: brandColor }}>{cleanDoctorDisplayName}</div>
                                                    {data.inpe_number && (
                                                        <div className="text-[9px] text-slate-500"><strong>INPE :</strong> <span className="font-mono">{data.inpe_number}</span></div>
                                                    )}
                                                    <div className="text-[9px] font-bold mt-1" style={{ color: brandColor }}>
                                                        Facture N° FAC-{new Date().getFullYear()}-0042
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {/* Bandeau Facture */}
                                        <div className="mb-3 flex items-center justify-between text-xs font-bold uppercase tracking-wider" style={getBannerStyle(style, brandColor, secondaryColor, contrastText)}>
                                            <span>Facture & Relevé d'Honoraires</span>
                                            <span className="text-[10px] font-normal">Dossier #42</span>
                                        </div>

                                        {/* Tableau actes exemple en DH */}
                                        <table className="w-full border-collapse text-[10px] mb-4">
                                            <thead>
                                                <tr style={getTableHeadStyle(style, brandColor, secondaryColor, brandSoftBg, contrastText)}>
                                                    <th className="py-1.5 px-2 text-left">Dent</th>
                                                    <th className="py-1.5 px-2 text-left">Désignation des Soins</th>
                                                    <th className="py-1.5 px-2 text-right">Montant (DH)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr className="border-b border-slate-200">
                                                    <td className="py-1.5 px-2 font-mono font-bold" style={{ color: brandColor }}>#16</td>
                                                    <td className="py-1.5 px-2 font-semibold">Traitement canalaire & reconstitution</td>
                                                    <td className="py-1.5 px-2 text-right font-mono font-bold">1 200,00 DH</td>
                                                </tr>
                                                <tr className="border-b border-slate-200 bg-slate-50/70">
                                                    <td className="py-1.5 px-2 font-mono font-bold" style={{ color: brandColor }}>Arcade</td>
                                                    <td className="py-1.5 px-2 font-semibold">Détartrage ultrasonique & polissage</td>
                                                    <td className="py-1.5 px-2 text-right font-mono font-bold">400,00 DH</td>
                                                </tr>
                                                <tr className="border-b border-slate-200">
                                                    <td className="py-1.5 px-2 font-mono font-bold" style={{ color: brandColor }}>#24</td>
                                                    <td className="py-1.5 px-2 font-semibold">Obturation composite esthétique</td>
                                                    <td className="py-1.5 px-2 text-right font-mono font-bold">300,00 DH</td>
                                                </tr>
                                            </tbody>
                                        </table>

                                        {/* Total / Payé / Reliquat + Cachet */}
                                        <div className="flex items-start justify-between gap-4 mt-3">
                                            <div className="w-36 text-center mt-2">
                                                <div className="text-[9px] font-bold" style={{ color: brandColor }}>Cachet & Signature</div>
                                                <div className="min-h-[48px] border border-dashed border-slate-300 rounded mt-1 flex items-center justify-center p-1">
                                                    {stampPreviewUrl && (
                                                        <img src={stampPreviewUrl} alt="Cachet" className="max-h-11 max-w-full object-contain" />
                                                    )}
                                                </div>
                                            </div>

                                            <div
                                                className="w-56 p-3 rounded-lg text-[10px] space-y-1"
                                                style={{ backgroundColor: brandSoftBg, border: `1.5px solid ${brandColor}` }}
                                            >
                                                <div className="flex justify-between">
                                                    <span className="text-slate-600">Total Facturé :</span>
                                                    <span className="font-mono font-bold">1 900,00 DH</span>
                                                </div>
                                                <div className="flex justify-between text-emerald-700">
                                                    <span>Total Payé :</span>
                                                    <span className="font-mono font-bold">1 200,00 DH</span>
                                                </div>
                                                <div className="flex justify-between pt-1 border-t font-bold" style={{ borderColor: brandColor, color: brandColor }}>
                                                    <span>Reliquat Dû :</span>
                                                    <span className="font-mono text-rose-700">700,00 DH</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="pt-2 mt-5 text-center text-[8px] text-slate-500" style={{ borderTop: `1px solid ${isClassic ? brandColor : '#e2e8f0'}` }}>
                                        {data.document_footer || `${data.name || 'Cabinet Dentaire'}${data.ice_number ? ` • ICE : ${data.ice_number}` : ''} • Tél : ${data.phone || '—'}`}
                                    </div>
                                </div>
                            )}

                            {/* ==================== 3. APERÇU CARTE DE VISITE 85x55mm ==================== */}
                            {activeTab === 'card' && (
                                <div className={`w-full max-w-[440px] space-y-6 ${previewFontClass}`}>
                                    <div className="text-center">
                                        <span className="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-full bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                            Format Imprimeur Standard • 85 × 55 mm (Recto / Verso)
                                        </span>
                                    </div>

                                    {/* RECTO */}
                                    <div>
                                        <div className="text-[10px] font-bold uppercase text-slate-400 mb-1.5">Recto</div>
                                        <div
                                            className="w-full aspect-[85/55] rounded-md shadow-xl relative overflow-hidden flex items-center justify-center p-6 text-center"
                                            style={{
                                                backgroundColor: style === 'modern' ? brandColor : '#ffffff',
                                                color: style === 'modern' ? contrastText : brandColor,
                                            }}
                                        >
                                            {/* Ornements selon style */}
                                            {style === 'modern' && (
                                                <>
                                                    <div className="absolute top-0 right-0 w-12 h-12" style={{ backgroundColor: secondaryColor }} />
                                                    <div className="absolute bottom-0 left-0 right-0 h-2.5" style={{ backgroundColor: secondaryColor }} />
                                                </>
                                            )}
                                            {style === 'classic' && (
                                                <div className="absolute inset-2.5 pointer-events-none" style={{ border: `3px double ${brandColor}` }} />
                                            )}
                                            {style === 'minimal' && (
                                                <>
                                                    <div className="absolute top-0 left-0 right-0 h-1.5" style={{ backgroundColor: brandColor }} />
                                                    <div className="absolute bottom-3 right-5 w-8 h-1" style={{ backgroundColor: secondaryColor }} />
                                                </>
                                            )}

                                            <div className="relative z-10 flex flex-col items-center">
                                                {logoPreviewUrl && (
                                                    <div className={style === 'modern' ? 'bg-white px-2.5 py-1.5 rounded mb-2 shadow-xs' : 'mb-2'}>
                                                        <img src={logoPreviewUrl} alt="Logo" className="h-10 max-w-[120px] object-contain" />
                                                    </div>
                                                )}
                                                <div className="text-sm sm:text-base font-bold uppercase tracking-wider">
                                                    {data.name || 'Cabinet Dentaire'}
                                                </div>
                                                {style === 'classic' && (
                                                    <div className="w-16 h-0.5 my-1.5" style={{ backgroundColor: secondaryColor }} />
                                                )}
                                                <div className="text-[11px] font-bold mt-1" style={{ color: secondaryColor }}>
                                                    {data.specialty || 'Chirurgien-Dentiste'}
                                                </div>
                                                {data.city && (
                                                    <div className="text-[10px] uppercase tracking-widest mt-2 opacity-80">
                                                        {data.city}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>

                                    {/* VERSO */}
                                    <div>
                                        <div className="text-[10px] font-bold uppercase text-slate-400 mb-1.5">Verso</div>
                                        <div className="w-full aspect-[85/55] rounded-md shadow-xl bg-white text-slate-800 relative overflow-hidden flex flex-col justify-between p-6">
                                            {style === 'modern' && (
                                                <>
                                                    <div className="absolute top-0 bottom-0 left-0 w-3.5" style={{ backgroundColor: brandColor }} />
                                                    <div className="absolute top-0 bottom-0 left-3.5 w-1" style={{ backgroundColor: secondaryColor }} />
                                                </>
                                            )}
                                            {style === 'classic' && (
                                                <div className="absolute inset-2.5 pointer-events-none" style={{ border: `3px double ${brandColor}` }} />
                                            )}
                                            {style === 'minimal' && (
                                                <div className="absolute top-0 left-0 right-0 h-1.5" style={{ backgroundColor: brandColor }} />
                                            )}

                                            <div className={style === 'modern' ? 'pl-4 relative z-10' : 'relative z-10'}>
                                                <div className="flex items-start justify-between border-b pb-2 mb-2.5" style={{ borderColor: isClassic ? brandColor : '#e2e8f0' }}>
                                                    <div>
                                                        <div className="text-sm font-bold" style={{ color: brandColor }}>
                                                            {cleanDoctorDisplayName}
                                                        </div>
                                                        <div className="text-[10px] font-bold" style={{ color: secondaryColor }}>
                                                            {data.specialty || 'Chirurgien-Dentiste'}
                                                        </div>
                                                    </div>
                                                    {data.inpe_number && (
                                                        <div className="text-right text-[9px] text-slate-400">
                                                            INPE
                                                            <div className="font-mono font-bold text-slate-800">{data.inpe_number}</div>
                                                        </div>
                                                    )}
                                                </div>

                                                <div className="space-y-1 text-[10.5px] text-slate-700">
                                                    <div className="flex gap-2">
                                                        <span className="font-bold w-14 shrink-0" style={{ color: brandColor }}>Tél :</span>
                                                        <span className="font-bold text-slate-900">{data.phone || '05 22 XX XX XX'}</span>
                                                    </div>
                                                    {(data.address || data.city) && (
                                                        <div className="flex gap-2">
                                                            <span className="font-bold w-14 shrink-0" style={{ color: brandColor }}>Adresse :</span>
                                                            <span>{[data.address, data.city].filter(Boolean).join(', ')}</span>
                                                        </div>
                                                    )}
                                                    {data.email && (
                                                        <div className="flex gap-2">
                                                            <span className="font-bold w-14 shrink-0" style={{ color: brandColor }}>Email :</span>
                                                            <span>{data.email}</span>
                                                        </div>
                                                    )}
                                                    {data.website && (
                                                        <div className="flex gap-2">
                                                            <span className="font-bold w-14 shrink-0" style={{ color: brandColor }}>Web :</span>
                                                            <span className="font-bold" style={{ color: secondaryColor }}>{data.website}</span>
                                                        </div>
                                                    )}
                                                </div>
                                            </div>

                                            <div className={`${style === 'modern' ? 'pl-4' : ''} relative z-10 text-[9px] text-slate-400`}>
                                                Consultation sur rendez-vous {data.name ? `• ${data.name}` : ''}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function isModernHeaderClass(style) {
    return style === 'modern' ? 'p-3.5 rounded-lg' : style === 'minimal' ? 'pt-2.5' : 'pt-1';
}

function getHeaderStyle(style, brandColor, brandSoftBg) {
    if (style === 'classic') {
        return { borderBottom: `3px double ${brandColor}` };
    }
    if (style === 'minimal') {
        return { borderTop: `3px solid ${brandColor}`, borderBottom: '1px solid #e2e8f0' };
    }
    return { backgroundColor: brandSoftBg, borderBottom: `2.5px solid ${brandColor}` };
}

function getPatientBoxStyle(style, brandColor) {
    if (style === 'classic') {
        return { backgroundColor: '#ffffff', border: '1px solid #cbd5e1', borderRadius: '2px' };
    }
    if (style === 'minimal') {
        return { backgroundColor: '#ffffff', borderTop: '1px solid #e2e8f0', borderBottom: '1px solid #e2e8f0', borderLeft: `3px solid ${brandColor}` };
    }
    return { backgroundColor: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '8px' };
}

function getBannerStyle(style, brandColor, secondaryColor, contrastText) {
    if (style === 'classic') {
        return {
            borderTop: `1.5px solid ${brandColor}`,
            borderBottom: `1.5px solid ${brandColor}`,
            color: brandColor,
            padding: '6px 4px',
            textAlign: 'center',
        };
    }
    if (style === 'minimal') {
        return {
            borderLeft: `4px solid ${secondaryColor}`,
            color: brandColor,
            padding: '3px 10px',
        };
    }
    return {
        backgroundColor: brandColor,
        color: contrastText,
        padding: '7px 12px',
        borderRadius: '6px',
    };
}

function getTableHeadStyle(style, brandColor, secondaryColor, brandSoftBg, contrastText) {
    if (style === 'classic') {
        return {
            backgroundColor: brandSoftBg,
            color: brandColor,
            borderTop: `1.5px solid ${brandColor}`,
            borderBottom: `1.5px solid ${brandColor}`,
        };
    }
    if (style === 'minimal') {
        return {
            backgroundColor: '#ffffff',
            color: brandColor,
            borderBottom: `1.5px solid ${brandColor}`,
        };
    }
    return {
        backgroundColor: brandColor,
        color: contrastText,
        borderBottom: `2px solid ${secondaryColor}`,
    };
}
