import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import useTranslation from '@/Hooks/useTranslation';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { t } = useTranslation();
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: 'dentist',
        cabinet_name: '',
        city: 'Casablanca',
        phone: '',
    });

    const submit = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title={t('Créer un Cabinet - DentiCare')} />

            <div className="mb-6 text-center">
                <h1 className="text-xl font-extrabold text-slate-900 dark:text-white">
                    {t('Créer votre Cabinet DentiCare')}
                </h1>
                <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    {t("Essai gratuit immédiat • Jusqu'à 50 patients inclus sans carte bancaire")}
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4">
                {/* Informations Cabinet */}
                <div className="p-3.5 rounded-xl bg-teal-50/70 dark:bg-slate-800/80 border border-teal-200/80 dark:border-slate-700 space-y-3">
                    <p className="text-[11px] font-bold uppercase tracking-wider text-teal-800 dark:text-teal-400">
                        {t('1. Votre Cabinet Dentaire')}
                    </p>

                    <div>
                        <InputLabel htmlFor="cabinet_name" value={t('Nom du cabinet dentaire *')} />
                        <TextInput
                            id="cabinet_name"
                            type="text"
                            name="cabinet_name"
                            value={data.cabinet_name}
                            className="mt-1 block w-full rounded-xl text-sm"
                            placeholder={t('ex: Cabinet Dentaire des Étoiles')}
                            onChange={(e) => setData('cabinet_name', e.target.value)}
                            required
                        />
                        <InputError message={errors.cabinet_name} className="mt-1 text-xs" />
                    </div>

                    <div className="grid grid-cols-2 gap-2">
                        <div>
                            <InputLabel htmlFor="city" value={t('Ville')} />
                            <TextInput
                                id="city"
                                type="text"
                                name="city"
                                value={data.city}
                                className="mt-1 block w-full rounded-xl text-sm"
                                placeholder="Casablanca"
                                onChange={(e) => setData('city', e.target.value)}
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="phone" value={t('Téléphone')} />
                            <TextInput
                                id="phone"
                                type="text"
                                name="phone"
                                value={data.phone}
                                className="mt-1 block w-full rounded-xl text-sm"
                                placeholder="05 22 45 67 89"
                                onChange={(e) => setData('phone', e.target.value)}
                            />
                        </div>
                    </div>
                </div>

                {/* Utilisateur Praticien ou Assistante */}
                <div className="space-y-3 pt-2">
                    <p className="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {t("2. Identité de l'Utilisateur")}
                    </p>

                    <div>
                        <InputLabel htmlFor="name" value={t('Nom et Prénom *')} />
                        <TextInput
                            id="name"
                            type="text"
                            name="name"
                            value={data.name}
                            className="mt-1 block w-full rounded-xl text-sm"
                            placeholder="Dr. Karim Alami"
                            onChange={(e) => setData('name', e.target.value)}
                            required
                        />
                        <InputError message={errors.name} className="mt-1 text-xs" />
                    </div>

                    <div>
                        <InputLabel htmlFor="role" value={t('Rôle au cabinet (RBAC) *')} />
                        <select
                            id="role"
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                            className="mt-1 block w-full rounded-xl border border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white text-sm focus:border-teal-500 focus:ring-teal-500"
                        >
                            <option value="dentist">{t('Chirurgien-Dentiste (Praticien - Accès Total)')}</option>
                            <option value="assistant">{t('Assistante Dentaire (Accueil, Agenda, Caisse)')}</option>
                        </select>
                        <InputError message={errors.role} className="mt-1 text-xs" />
                    </div>

                    <div>
                        <InputLabel htmlFor="email" value={t('Adresse Email Professionnelle *')} />
                        <TextInput
                            id="email"
                            type="email"
                            name="email"
                            value={data.email}
                            className="mt-1 block w-full rounded-xl text-sm"
                            placeholder="contact@cabinet.ma"
                            onChange={(e) => setData('email', e.target.value)}
                            required
                        />
                        <InputError message={errors.email} className="mt-1 text-xs" />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <InputLabel htmlFor="password" value={t('Mot de passe *')} />
                            <TextInput
                                id="password"
                                type="password"
                                name="password"
                                value={data.password}
                                className="mt-1 block w-full rounded-xl text-sm"
                                placeholder="••••••••"
                                onChange={(e) => setData('password', e.target.value)}
                                required
                            />
                            <InputError message={errors.password} className="mt-1 text-xs" />
                        </div>

                        <div>
                            <InputLabel htmlFor="password_confirmation" value={t('Confirmation *')} />
                            <TextInput
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                value={data.password_confirmation}
                                className="mt-1 block w-full rounded-xl text-sm"
                                placeholder="••••••••"
                                onChange={(e) => setData('password_confirmation', e.target.value)}
                                required
                            />
                            <InputError message={errors.password_confirmation} className="mt-1 text-xs" />
                        </div>
                    </div>
                </div>

                <div className="pt-4">
                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full py-3 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow-md shadow-teal-600/25 transition"
                    >
                        {processing ? t('Création du cabinet...') : t('Créer mon Cabinet DentiCare')}
                    </button>
                </div>

                <div className="text-center pt-3 border-t border-slate-100 dark:border-slate-800">
                    <span className="text-xs text-slate-500 dark:text-slate-400">{t('Déjà inscrit ?')} </span>
                    <Link
                        href={route('login')}
                        className="text-xs font-bold text-teal-600 dark:text-teal-400 hover:text-teal-700"
                    >
                        {t('Se connecter')}
                    </Link>
                </div>
            </form>
        </GuestLayout>
    );
}
