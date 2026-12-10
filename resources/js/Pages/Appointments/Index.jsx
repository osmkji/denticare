import { useState, useMemo } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import AppointmentModal from '@/Components/AppointmentModal';
import WhatsAppButton from '@/Components/WhatsAppButton';
import useTranslation from '@/Hooks/useTranslation';
import { Head, router } from '@inertiajs/react';

export default function AppointmentsIndex({
    auth,
    appointments = [],
    waitingRoom = [],
    currentDate,
    viewMode: initialViewMode = 'week',
    weekStart,
    weekEnd,
    patients = [],
    dentists = [],
}) {
    const { t, formatDate, intlLocale } = useTranslation();
    const user = auth.user;
    const [viewMode, setViewMode] = useState(initialViewMode); // 'week', 'day', 'list'
    const [selectedDate, setSelectedDate] = useState(currentDate || new Date().toISOString().split('T')[0]);
    const [showCreateModal, setShowCreateModal] = useState(false);
    const [modalPrefilledDate, setModalPrefilledDate] = useState('');
    const [modalPrefilledTime, setModalPrefilledTime] = useState('09:00');
    const [listStatusFilter, setListStatusFilter] = useState('all');
    const [listSearch, setListSearch] = useState('');

    // Créneaux horaires de 08h30 à 19h00 (par tranches de 30 min)
    const timeSlots = useMemo(() => {
        const slots = [];
        let currentHour = 8;
        let currentMin = 30;

        while (currentHour < 19 || (currentHour === 19 && currentMin === 0)) {
            const hStr = String(currentHour).padStart(2, '0');
            const mStr = String(currentMin).padStart(2, '0');
            slots.push(`${hStr}:${mStr}`);

            currentMin += 30;
            if (currentMin >= 60) {
                currentHour += 1;
                currentMin = 0;
            }
        }
        return slots;
    }, []);

    // Jours de la semaine courante (Lundi au Samedi)
    const weekDays = useMemo(() => {
        const base = new Date(selectedDate);
        // Trouve le lundi de la semaine courante
        const day = base.getDay();
        const diff = base.getDate() - day + (day === 0 ? -6 : 1);
        const monday = new Date(base.setDate(diff));

        const days = [];
        const dayLabels = [t('Lundi'), t('Mardi'), t('Mercredi'), t('Jeudi'), t('Vendredi'), t('Samedi')];

        for (let i = 0; i < 6; i++) {
            const d = new Date(monday);
            d.setDate(monday.getDate() + i);
            const dateStr = d.toISOString().split('T')[0];
            const isToday = dateStr === new Date().toISOString().split('T')[0];
            days.push({
                dateStr,
                dayName: dayLabels[i],
                dayNumber: d.getDate(),
                monthName: d.toLocaleDateString(intlLocale, { month: 'short' }),
                isToday,
            });
        }
        return days;
    }, [selectedDate, intlLocale, t]);

    // Navigation de date
    const navigateDate = (deltaDays) => {
        const current = new Date(selectedDate);
        current.setDate(current.getDate() + deltaDays);
        const newDateStr = current.toISOString().split('T')[0];
        setSelectedDate(newDateStr);
        router.get(
            route('appointments.index'),
            { date: newDateStr, view_mode: viewMode },
            { preserveState: true }
        );
    };

    const goToToday = () => {
        const todayStr = new Date().toISOString().split('T')[0];
        setSelectedDate(todayStr);
        router.get(
            route('appointments.index'),
            { date: todayStr, view_mode: viewMode },
            { preserveState: true }
        );
    };

    const handleViewModeChange = (mode) => {
        setViewMode(mode);
        router.get(
            route('appointments.index'),
            { date: selectedDate, view_mode: mode },
            { preserveState: true }
        );
    };

    const handleDateInputChange = (e) => {
        const newDate = e.target.value;
        setSelectedDate(newDate);
        router.get(
            route('appointments.index'),
            { date: newDate, view_mode: viewMode },
            { preserveState: true }
        );
    };

    const openCreateAtSlot = (dateStr, timeStr) => {
        setModalPrefilledDate(dateStr);
        setModalPrefilledTime(timeStr);
        setShowCreateModal(true);
    };

    const updateStatus = (id, status) => {
        router.patch(route('appointments.status', id), { status }, { preserveScroll: true });
    };

    const handleDelete = (id) => {
        if (confirm(t('Confirmez-vous la suppression de ce rendez-vous ?'))) {
            router.delete(route('appointments.destroy', id), { preserveScroll: true });
        }
    };

    // Configuration des styles et badges de statut
    const statusConfig = {
        scheduled: {
            label: t('Programmé'),
            badge: 'bg-blue-100 dark:bg-blue-950/70 text-blue-900 dark:text-blue-200 border-blue-200 dark:border-blue-800',
            cardBg: 'bg-blue-50/90 dark:bg-blue-950/40 border-s-4 border-blue-500 text-blue-950 dark:text-blue-100 hover:bg-blue-100/90 dark:hover:bg-blue-900/40',
            dot: 'bg-blue-500',
        },
        waiting: {
            label: t("En salle d'attente"),
            badge: 'bg-amber-100 dark:bg-amber-950/70 text-amber-900 dark:text-amber-200 border-amber-200 dark:border-amber-800',
            cardBg: 'bg-amber-50/90 dark:bg-amber-950/40 border-s-4 border-amber-500 text-amber-950 dark:text-amber-100 hover:bg-amber-100/90 dark:hover:bg-amber-900/40',
            dot: 'bg-amber-500',
        },
        in_chair: {
            label: t('Au Fauteuil'),
            badge: 'bg-[#2a9d8f]/20 dark:bg-[#2a9d8f]/30 text-[#0f4c5c] dark:text-teal-200 border-[#2a9d8f]/30 dark:border-[#2a9d8f]/50',
            cardBg: 'bg-teal-50/95 dark:bg-teal-950/40 border-s-4 border-[#2a9d8f] text-[#0f4c5c] dark:text-teal-100 hover:bg-teal-100/90 dark:hover:bg-teal-900/40',
            dot: 'bg-[#2a9d8f]',
        },
        completed: {
            label: t('Terminé'),
            badge: 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-900 dark:text-emerald-200 border-emerald-200 dark:border-emerald-800',
            cardBg: 'bg-emerald-50/90 dark:bg-emerald-950/40 border-s-4 border-emerald-500 text-emerald-950 dark:text-emerald-100 hover:bg-emerald-100/90 dark:hover:bg-emerald-900/40',
            dot: 'bg-emerald-500',
        },
        cancelled: {
            label: t('Annulé'),
            badge: 'bg-rose-100 dark:bg-rose-950/70 text-rose-800 dark:text-rose-200 border-rose-200 dark:border-rose-800',
            cardBg: 'bg-rose-50/80 dark:bg-rose-950/40 border-s-4 border-rose-400 text-rose-900 dark:text-rose-200 line-through opacity-60',
            dot: 'bg-rose-500',
        },
        no_show: {
            label: t('Absent (No-show)'),
            badge: 'bg-slate-200 dark:bg-slate-800 text-slate-800 dark:text-slate-300 border-slate-300 dark:border-slate-700',
            cardBg: 'bg-slate-100 dark:bg-slate-800/60 border-s-4 border-slate-400 text-slate-700 dark:text-slate-300 opacity-70',
            dot: 'bg-slate-400',
        },
    };

    // Filtrage pour la vue liste
    const filteredListAppointments = useMemo(() => {
        return appointments.filter((apt) => {
            const matchesStatus = listStatusFilter === 'all' || apt.status === listStatusFilter;
            const patientName = `${apt.patient?.first_name || ''} ${apt.patient?.last_name || ''}`.toLowerCase();
            const motif = (apt.motif || '').toLowerCase();
            const q = listSearch.toLowerCase();
            const matchesSearch = !q || patientName.includes(q) || motif.includes(q);
            return matchesStatus && matchesSearch;
        });
    }, [appointments, listStatusFilter, listSearch]);

    return (
        <AuthenticatedLayout>
            <Head title={t('Agenda & Prise de Rendez-vous - DentiCare')} />

            {/* BARRE SUPÉRIEURE DE L'AGENDA */}
            <div className="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition-colors duration-200">
                {/* Titre & Navigation Date */}
                <div className="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div>
                        <div className="flex items-center gap-2">
                            <span className="text-[11px] font-black uppercase tracking-wider text-[#2a9d8f] dark:text-[#2a9d8f] bg-[#2a9d8f]/10 dark:bg-[#2a9d8f]/20 px-2.5 py-0.5 rounded-full border border-[#2a9d8f]/20 dark:border-[#2a9d8f]/40">
                                {t('Planning Médical & WhatsApp')}
                            </span>
                            <span className="text-xs text-slate-400 dark:text-slate-600">•</span>
                            <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">{auth?.cabinet?.name || 'Cabinet DentiCare'}</span>
                        </div>
                        <h1 className="text-2xl font-black text-[#0f4c5c] dark:text-cyan-300 mt-1">
                            {t('Agenda & Prise de Rendez-vous')}
                        </h1>
                    </div>

                    {/* Navigation Semaine / Jour */}
                    <div className="flex items-center gap-1.5 bg-slate-100 dark:bg-slate-800 p-1 rounded-2xl border border-slate-200/80 dark:border-slate-700 self-start sm:self-auto">
                        <button
                            type="button"
                            onClick={() => navigateDate(viewMode === 'day' ? -1 : -7)}
                            className="w-8 h-8 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-xs transition shadow-xs"
                            title={t('Période précédente')}
                        >
                            <span className="rtl:rotate-180 inline-block">←</span>
                        </button>
                        <button
                            type="button"
                            onClick={goToToday}
                            className="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-[#0f4c5c] dark:text-cyan-300 font-black text-xs transition shadow-xs"
                        >
                            {t("Aujourd'hui")}
                        </button>
                        <button
                            type="button"
                            onClick={() => navigateDate(viewMode === 'day' ? 1 : 7)}
                            className="w-8 h-8 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-xs transition shadow-xs"
                            title={t('Période suivante')}
                        >
                            <span className="rtl:rotate-180 inline-block">→</span>
                        </button>
                        <input
                            type="date"
                            value={selectedDate}
                            onChange={handleDateInputChange}
                            className="text-xs font-bold rounded-xl border-slate-200 dark:border-slate-700 focus:border-[#2a9d8f] focus:ring-[#2a9d8f] py-1 px-2.5 bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 ms-1"
                        />
                    </div>
                </div>

                {/* Sélecteur de vue (Semaine par défaut, Jour, Liste) & Bouton Nouveau RDV */}
                <div className="flex items-center gap-3 flex-wrap">
                    <div className="flex items-center bg-slate-100 dark:bg-slate-800 p-1 rounded-2xl border border-slate-200/80 dark:border-slate-700">
                        <button
                            type="button"
                            onClick={() => handleViewModeChange('week')}
                            className={`px-3.5 py-1.5 rounded-xl text-xs font-black transition flex items-center gap-1.5 ${
                                viewMode === 'week'
                                    ? 'bg-white dark:bg-slate-700 text-[#0f4c5c] dark:text-cyan-300 shadow-xs'
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                            }`}
                        >
                            <span>📅</span>
                            <span>{t('Semaine')}</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => handleViewModeChange('day')}
                            className={`px-3.5 py-1.5 rounded-xl text-xs font-black transition flex items-center gap-1.5 ${
                                viewMode === 'day'
                                    ? 'bg-white dark:bg-slate-700 text-[#0f4c5c] dark:text-cyan-300 shadow-xs'
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                            }`}
                        >
                            <span>☀️</span>
                            <span>{t('Jour')}</span>
                        </button>
                        <button
                            type="button"
                            onClick={() => handleViewModeChange('list')}
                            className={`px-3.5 py-1.5 rounded-xl text-xs font-black transition flex items-center gap-1.5 ${
                                viewMode === 'list'
                                    ? 'bg-white dark:bg-slate-700 text-[#0f4c5c] dark:text-cyan-300 shadow-xs'
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white'
                            }`}
                        >
                            <span>📋</span>
                            <span>{t('Liste')}</span>
                        </button>
                    </div>

                    <button
                        type="button"
                        onClick={() => {
                            setModalPrefilledDate(selectedDate);
                            setModalPrefilledTime('09:00');
                            setShowCreateModal(true);
                        }}
                        className="px-4 py-2.5 rounded-2xl bg-[#0f4c5c] hover:bg-[#0f4c5c]/90 dark:bg-[#146c82] dark:hover:bg-[#0f4c5c] text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition flex items-center gap-2"
                    >
                        <span>+ {t('Nouveau RDV')}</span>
                    </button>
                </div>
            </div>

            {/* BANDEAU SALLE D'ATTENTE INTERACTIVE */}
            {waitingRoom.length > 0 && (
                <div className="p-5 rounded-3xl bg-gradient-to-r from-[#0f4c5c] to-[#176274] dark:from-slate-900 dark:to-cyan-950 border dark:border-slate-800 text-white shadow-lg mb-6">
                    <div className="flex items-center justify-between pb-3 border-b border-white/10">
                        <div className="flex items-center gap-2.5">
                            <span className="w-2.5 h-2.5 rounded-full bg-[#2a9d8f] animate-ping" />
                            <h2 className="text-sm font-black uppercase tracking-wider text-white">
                                {t("Salle d'Attente Interactive (:count au cabinet)", { count: waitingRoom.length })}
                            </h2>
                        </div>
                        <span className="text-xs text-[#2a9d8f] font-bold">
                            {t("Chronomètre d'attente actif")}
                        </span>
                    </div>

                    <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        {waitingRoom.map((apt) => (
                            <div
                                key={apt.id}
                                className="p-3.5 rounded-2xl bg-white/10 dark:bg-slate-800/60 backdrop-blur-md border border-white/15 dark:border-slate-700/60 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between">
                                        <span className="font-extrabold text-xs text-white">
                                            {apt.patient?.first_name} {apt.patient?.last_name}
                                        </span>
                                        <span
                                            className={`text-[9px] font-black uppercase px-2 py-0.5 rounded-full ${
                                                apt.status === 'in_chair'
                                                    ? 'bg-[#2a9d8f] text-white'
                                                    : 'bg-amber-400 text-amber-950'
                                            }`}
                                        >
                                            {apt.status === 'in_chair' ? t('Au Fauteuil') : t('En Attente')}
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-white/80 mt-1 truncate">{apt.motif}</p>
                                </div>

                                <div className="mt-3 pt-2.5 border-t border-white/10 flex items-center justify-between gap-2">
                                    <WhatsAppButton
                                        phone={apt.patient?.phone}
                                        patientFirstName={apt.patient?.first_name}
                                        dentistName={apt.dentist?.name}
                                        scheduledAt={apt.scheduled_at}
                                        size="icon-only"
                                    />

                                    {apt.status === 'waiting' ? (
                                        <button
                                            type="button"
                                            onClick={() => updateStatus(apt.id, 'in_chair')}
                                            className="flex-1 py-1 px-2 rounded-xl bg-[#2a9d8f] hover:bg-[#21867a] text-white text-[11px] font-black transition text-center"
                                        >
                                            {t('Fauteuil')} <span className="rtl:rotate-180 inline-block">→</span>
                                        </button>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => updateStatus(apt.id, 'completed')}
                                            className="flex-1 py-1 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black transition text-center"
                                        >
                                            {t('Terminer')} ✓
                                        </button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}

            {/* VUE 1 : CALENDRIER SEMAINE (PAR DÉFAUT) */}
            {viewMode === 'week' && (
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-200">
                    {/* Légende de la semaine */}
                    <div className="p-4 px-6 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div className="font-extrabold text-[#0f4c5c] dark:text-cyan-300">
                            {t('Semaine du :start au :end', {
                                start: `${weekDays[0]?.dayNumber} ${weekDays[0]?.monthName}`,
                                end: `${weekDays[5]?.dayNumber} ${weekDays[5]?.monthName}`,
                            })}
                        </div>

                        {/* Légende des statuts */}
                        <div className="flex items-center gap-3 flex-wrap text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            <span className="flex items-center gap-1.5">
                                <span className="w-2.5 h-2.5 rounded-full bg-blue-500" /> {t('Programmé')}
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="w-2.5 h-2.5 rounded-full bg-amber-400" /> {t('En attente')}
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="w-2.5 h-2.5 rounded-full bg-[#2a9d8f]" /> {t('Au fauteuil')}
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" /> {t('Terminé')}
                            </span>
                        </div>
                    </div>

                    {/* Grille Calendrier : 6 Colonnes de Jours (Lun - Sam) */}
                    <div className="overflow-x-auto">
                        <div className="min-w-[950px]">
                            {/* En-tête des colonnes jours */}
                            <div className="grid grid-cols-7 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/80 text-center">
                                <div className="p-3 text-[11px] font-black uppercase text-slate-400 dark:text-slate-500 border-e border-slate-200 dark:border-slate-800">
                                    {t('Heure')}
                                </div>
                                {weekDays.map((day) => (
                                    <div
                                        key={day.dateStr}
                                        className={`p-3 border-e border-slate-200 dark:border-slate-800 last:border-e-0 ${
                                            day.isToday ? 'bg-[#0f4c5c]/10 dark:bg-cyan-950/40 text-[#0f4c5c] dark:text-cyan-300' : 'text-slate-700 dark:text-slate-300'
                                        }`}
                                    >
                                        <span className="block text-[11px] font-black uppercase tracking-wider">
                                            {day.dayName}
                                        </span>
                                        <span className={`inline-block font-mono font-black text-sm px-2 py-0.5 rounded-full mt-0.5 ${
                                            day.isToday ? 'bg-[#0f4c5c] dark:bg-cyan-600 text-white' : 'text-slate-800 dark:text-slate-200'
                                        }`}>
                                            {day.dayNumber} {day.monthName}
                                        </span>
                                    </div>
                                ))}
                            </div>

                            {/* Corps de la grille avec créneaux de 08h30 à 19h00 */}
                            <div className="divide-y divide-slate-100 dark:divide-slate-800">
                                {timeSlots.map((time) => (
                                    <div key={time} className="grid grid-cols-7 min-h-[58px]">
                                        {/* Colonne horaire */}
                                        <div className="p-2 border-e border-slate-200 dark:border-slate-800 text-center text-[11px] font-mono font-bold text-slate-400 dark:text-slate-500 bg-slate-50/30 dark:bg-slate-900/40 flex items-start justify-center pt-2.5">
                                            {time}
                                        </div>

                                        {/* 6 Colonnes pour chaque jour */}
                                        {weekDays.map((day) => {
                                            // Recherche les rendez-vous débutant sur ce créneau (dans la tranche de 30 min)
                                            const slotAppointments = appointments.filter((apt) => {
                                                const aptDate = apt.scheduled_at.split('T')[0];
                                                const aptTime = apt.scheduled_at.split('T')[1].slice(0, 5);
                                                return aptDate === day.dateStr && aptTime === time;
                                            });

                                            return (
                                                <div
                                                    key={day.dateStr + time}
                                                    onClick={() => openCreateAtSlot(day.dateStr, time)}
                                                    className="p-1 border-e border-slate-100 dark:border-slate-800/80 last:border-e-0 hover:bg-slate-50/90 dark:hover:bg-slate-800/50 transition-colors relative cursor-pointer group"
                                                >
                                                    {/* Bouton d'ajout fantôme au survol du créneau */}
                                                    {slotAppointments.length === 0 && (
                                                        <span className="opacity-0 group-hover:opacity-100 transition-opacity absolute inset-0 flex items-center justify-center text-[11px] font-bold text-slate-400 dark:text-slate-500">
                                                            {t('+ RDV')}
                                                        </span>
                                                    )}

                                                    {/* Rendez-vous programmés sur ce créneau */}
                                                    {slotAppointments.map((apt) => {
                                                        const conf = statusConfig[apt.status] || statusConfig.scheduled;
                                                        return (
                                                            <div
                                                                key={apt.id}
                                                                onClick={(e) => e.stopPropagation()}
                                                                className={`p-2 rounded-xl text-xs mb-1 transition shadow-xs flex flex-col justify-between ${conf.cardBg}`}
                                                            >
                                                                <div>
                                                                    <div className="flex items-start justify-between gap-1">
                                                                        <span className="font-extrabold text-slate-900 leading-tight line-clamp-1">
                                                                            {apt.patient?.first_name} {apt.patient?.last_name}
                                                                        </span>
                                                                        
                                                                        {/* BOUTON WHATSAPP VERT OFFICIEL (FORMAT 2126...) */}
                                                                        <WhatsAppButton
                                                                            phone={apt.patient?.phone}
                                                                            patientFirstName={apt.patient?.first_name}
                                                                            dentistName={apt.dentist?.name}
                                                                            scheduledAt={apt.scheduled_at}
                                                                            size="icon-only"
                                                                        />
                                                                    </div>

                                                                    <div className="flex items-center gap-1.5 mt-1">
                                                                        <span className="text-[10px] font-mono font-bold bg-white/70 px-1.5 py-0.2 rounded text-slate-700">
                                                                            {time} • {apt.duration_minutes}m
                                                                        </span>
                                                                        <span className="text-[10px] font-bold text-slate-600 truncate">
                                                                            {apt.motif}
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                {/* Mini actions rapides */}
                                                                <div className="mt-2 pt-1.5 border-t border-black/5 flex items-center justify-between text-[10px]">
                                                                    <span className="font-semibold text-slate-500">
                                                                        Dr. {apt.dentist?.name ? apt.dentist.name.split(' ')[0] : 'Martin'}
                                                                    </span>

                                                                    {apt.status === 'scheduled' && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => updateStatus(apt.id, 'waiting')}
                                                                            className="font-black text-amber-700 hover:underline"
                                                                        >
                                                                            {t('Arrivé')} <span className="rtl:rotate-180 inline-block">→</span>
                                                                        </button>
                                                                    )}
                                                                    {apt.status === 'waiting' && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => updateStatus(apt.id, 'in_chair')}
                                                                            className="font-black text-[#0f4c5c] hover:underline"
                                                                        >
                                                                            {t('Fauteuil')} <span className="rtl:rotate-180 inline-block">→</span>
                                                                        </button>
                                                                    )}
                                                                    {apt.status === 'in_chair' && (
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => updateStatus(apt.id, 'completed')}
                                                                            className="font-black text-emerald-700 hover:underline"
                                                                        >
                                                                            {t('Terminer')} ✓
                                                                        </button>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            );
                                        })}
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* VUE 2 : CALENDRIER JOUR */}
            {viewMode === 'day' && (
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-200">
                    <div className="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h2 className="text-base font-black text-[#0f4c5c] dark:text-cyan-300">
                                {t('Programme du :date', {
                                    date: formatDate(selectedDate, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
                                })}
                            </h2>
                            <p className="text-xs text-slate-400 dark:text-slate-500 mt-0.5">
                                {t('Créneaux consultatoires de 08h30 à 19h00')}
                            </p>
                        </div>
                    </div>

                    <div className="divide-y divide-slate-100 dark:divide-slate-800">
                        {timeSlots.map((time) => {
                            const slotAppointments = appointments.filter((apt) => {
                                const aptDate = apt.scheduled_at.split('T')[0];
                                const aptTime = apt.scheduled_at.split('T')[1].slice(0, 5);
                                return aptDate === selectedDate && aptTime === time;
                            });

                            return (
                                <div key={time} className="p-3.5 hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors flex items-start gap-4">
                                    <div className="w-16 text-center font-mono font-bold text-xs text-slate-400 dark:text-slate-500 pt-1 shrink-0">
                                        {time}
                                    </div>

                                    <div className="flex-1">
                                        {slotAppointments.length === 0 ? (
                                            <button
                                                type="button"
                                                onClick={() => openCreateAtSlot(selectedDate, time)}
                                                className="w-full py-2.5 px-3 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 text-slate-400 dark:text-slate-500 hover:border-[#2a9d8f] hover:text-[#2a9d8f] hover:bg-[#2a9d8f]/5 text-xs font-bold transition text-start"
                                            >
                                                {t('+ Créneau disponible (Cliquer pour réserver à :time)', { time })}
                                            </button>
                                        ) : (
                                            <div className="space-y-2">
                                                {slotAppointments.map((apt) => {
                                                    const conf = statusConfig[apt.status] || statusConfig.scheduled;
                                                    return (
                                                        <div
                                                            key={apt.id}
                                                            className={`p-4 rounded-2xl border dark:border-slate-800 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 ${conf.cardBg}`}
                                                        >
                                                            <div className="flex items-center gap-4">
                                                                <div className="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 shadow-xs flex items-center justify-center font-mono font-black text-xs text-[#0f4c5c] dark:text-cyan-300 shrink-0 border border-slate-200/50 dark:border-slate-700">
                                                                    {time}
                                                                </div>
                                                                <div>
                                                                    <div className="flex items-center gap-2">
                                                                        <span className="font-extrabold text-sm text-slate-900 dark:text-white">
                                                                            {apt.patient?.first_name} {apt.patient?.last_name}
                                                                        </span>
                                                                        <span className="text-xs text-slate-500 dark:text-slate-400 font-mono">
                                                                            {apt.patient?.phone || 'Sans tél'}
                                                                        </span>
                                                                    </div>
                                                                    <p className="text-xs text-slate-700 dark:text-slate-300 font-bold mt-0.5">
                                                                        {apt.motif} • <span className="font-normal">{apt.duration_minutes} minutes</span>
                                                                    </p>
                                                                    <p className="text-[11px] text-slate-500 dark:text-slate-400">
                                                                        Praticien : Dr. {apt.dentist?.name || 'Sophie Martin'}
                                                                        {apt.notes && ` • « ${apt.notes} »`}
                                                                    </p>
                                                                </div>
                                                            </div>

                                                            <div className="flex items-center gap-2.5 self-end md:self-center">
                                                                {/* BOUTON WHATSAPP OFFICIEL MAROCAIN */}
                                                                <WhatsAppButton
                                                                    phone={apt.patient?.phone}
                                                                    patientFirstName={apt.patient?.first_name}
                                                                    dentistName={apt.dentist?.name}
                                                                    scheduledAt={apt.scheduled_at}
                                                                    size="normal"
                                                                />

                                                                {apt.status === 'scheduled' && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => updateStatus(apt.id, 'waiting')}
                                                                        className="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs transition"
                                                                    >
                                                                        {t('Marquer Arrivé')}
                                                                    </button>
                                                                )}
                                                                {apt.status === 'waiting' && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => updateStatus(apt.id, 'in_chair')}
                                                                        className="px-3 py-1.5 rounded-xl bg-[#2a9d8f] hover:bg-[#21867a] text-white font-bold text-xs transition"
                                                                    >
                                                                        {t('Au Fauteuil')} <span className="rtl:rotate-180 inline-block">→</span>
                                                                    </button>
                                                                )}
                                                                {apt.status === 'in_chair' && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => updateStatus(apt.id, 'completed')}
                                                                        className="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition"
                                                                    >
                                                                        {t('Terminer')} ✓
                                                                    </button>
                                                                )}

                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleDelete(apt.id)}
                                                                    className="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 flex items-center justify-center transition"
                                                                    title={t('Supprimer ce rendez-vous')}
                                                                >
                                                                    ✕
                                                                </button>
                                                            </div>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {/* VUE 3 : CALENDRIER LISTE */}
            {viewMode === 'list' && (
                <div className="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm p-6 transition-colors duration-200">
                    {/* Filtres de la vue liste */}
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div className="flex items-center gap-2">
                            <input
                                type="text"
                                value={listSearch}
                                onChange={(e) => setListSearch(e.target.value)}
                                placeholder={t('Filtrer par patient, motif...')}
                                className="text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 focus:border-[#2a9d8f] focus:ring-[#2a9d8f] w-64"
                            />
                        </div>

                        <div className="flex items-center gap-1.5 overflow-x-auto">
                            {['all', 'scheduled', 'waiting', 'in_chair', 'completed'].map((st) => (
                                <button
                                    key={st}
                                    type="button"
                                    onClick={() => setListStatusFilter(st)}
                                    className={`px-3 py-1 rounded-xl text-xs font-bold transition capitalize ${
                                        listStatusFilter === st
                                            ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white'
                                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700'
                                    }`}
                                >
                                    {st === 'all' ? t('Tous') : statusConfig[st]?.label || st}
                                </button>
                            ))}
                        </div>
                    </div>

                    {/* Table Liste */}
                    <div className="overflow-x-auto mt-4">
                        <table className="w-full text-start text-xs">
                            <thead>
                                <tr className="border-b border-slate-100 dark:border-slate-800 text-[11px] font-black uppercase text-slate-400 dark:text-slate-500 tracking-wider">
                                    <th className="py-3 px-3">{t('Date & Heure')}</th>
                                    <th className="py-3 px-3">{t('Patient')}</th>
                                    <th className="py-3 px-3">{t('Motif')}</th>
                                    <th className="py-3 px-3">{t('Durée')}</th>
                                    <th className="py-3 px-3">{t('Praticien')}</th>
                                    <th className="py-3 px-3 text-center">{t('Rappel WhatsApp')}</th>
                                    <th className="py-3 px-3 text-center">{t('Statut')}</th>
                                    <th className="py-3 px-3 text-end">{t('Actions')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                {filteredListAppointments.length === 0 ? (
                                    <tr>
                                        <td colSpan="8" className="py-8 text-center text-slate-400 dark:text-slate-500 font-medium">
                                            {t('Aucun rendez-vous ne correspond aux critères.')}
                                        </td>
                                    </tr>
                                ) : (
                                    filteredListAppointments.map((apt) => {
                                        const conf = statusConfig[apt.status] || statusConfig.scheduled;
                                        return (
                                            <tr key={apt.id} className="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                                <td className="py-3.5 px-3 whitespace-nowrap font-mono font-bold text-slate-800 dark:text-slate-200">
                                                    {formatDate(apt.scheduled_at, { day: '2-digit', month: '2-digit' })} • {new Date(apt.scheduled_at).toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' })}
                                                </td>
                                                <td className="py-3.5 px-3">
                                                    <span className="font-extrabold text-slate-900 dark:text-white block">
                                                        {apt.patient?.first_name} {apt.patient?.last_name}
                                                    </span>
                                                    <span className="text-[11px] text-slate-400 dark:text-slate-500 font-mono">
                                                        {apt.patient?.phone || t('Pas de tél')}
                                                    </span>
                                                </td>
                                                <td className="py-3.5 px-3 font-semibold text-slate-700 dark:text-slate-300">
                                                    {apt.motif}
                                                </td>
                                                <td className="py-3.5 px-3 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                                    {apt.duration_minutes} min
                                                </td>
                                                <td className="py-3.5 px-3 text-slate-700 dark:text-slate-300 font-medium whitespace-nowrap">
                                                    {apt.dentist?.name || 'Dr. Sophie Martin'}
                                                </td>
                                                <td className="py-3.5 px-3 text-center whitespace-nowrap">
                                                    <WhatsAppButton
                                                        phone={apt.patient?.phone}
                                                        patientFirstName={apt.patient?.first_name}
                                                        dentistName={apt.dentist?.name}
                                                        scheduledAt={apt.scheduled_at}
                                                        size="small"
                                                    />
                                                </td>
                                                <td className="py-3.5 px-3 text-center whitespace-nowrap">
                                                    <span className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider border ${conf.badge}`}>
                                                        <span className={`w-1.5 h-1.5 rounded-full ${conf.dot}`} />
                                                        {conf.label}
                                                    </span>
                                                </td>
                                                <td className="py-3.5 px-3 text-end whitespace-nowrap">
                                                    <div className="flex items-center justify-end gap-1.5">
                                                        {apt.status === 'scheduled' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => updateStatus(apt.id, 'waiting')}
                                                                className="px-2.5 py-1 rounded-lg bg-amber-500 text-white font-bold text-[11px] hover:bg-amber-600 transition"
                                                            >
                                                                {t('Arrivé')}
                                                            </button>
                                                        )}
                                                        {apt.status === 'waiting' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => updateStatus(apt.id, 'in_chair')}
                                                                className="px-2.5 py-1 rounded-lg bg-[#2a9d8f] text-white font-bold text-[11px] hover:bg-[#21867a] transition"
                                                            >
                                                                {t('Fauteuil')} <span className="rtl:rotate-180 inline-block">→</span>
                                                            </button>
                                                        )}
                                                        {apt.status === 'in_chair' && (
                                                            <button
                                                                type="button"
                                                                onClick={() => updateStatus(apt.id, 'completed')}
                                                                className="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700 transition"
                                                            >
                                                                {t('Terminer')} ✓
                                                            </button>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => handleDelete(apt.id)}
                                                            className="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 flex items-center justify-center transition"
                                                            title={t('Supprimer')}
                                                        >
                                                            ✕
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

            {/* MODALE D'AJOUT DE RENDEZ-VOUS */}
            <AppointmentModal
                show={showCreateModal}
                onClose={() => setShowCreateModal(false)}
                patients={patients}
                dentists={dentists}
                initialDate={modalPrefilledDate || selectedDate}
                initialTime={modalPrefilledTime}
            />
        </AuthenticatedLayout>
    );
}
