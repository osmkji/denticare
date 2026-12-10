import { useState, useEffect, useRef } from 'react';
import { usePage } from '@inertiajs/react';
import axios from 'axios';
import UpgradeModal from '@/Components/UpgradeModal';

import useTranslation from '@/Hooks/useTranslation';

export default function ChatWidget() {
    const { auth } = usePage().props;
    const { t, intlLocale } = useTranslation();
    const cabinet = auth?.cabinet;

    const [isOpen, setIsOpen] = useState(false);
    const [messages, setMessages] = useState([]);
    const [inputValue, setInputValue] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    const [showUpgradeModal, setShowUpgradeModal] = useState(false);
    const [upgradeData, setUpgradeData] = useState(null);
    const [copiedIndex, setCopiedIndex] = useState(null);
    const [quota, setQuota] = useState({
        used: cabinet?.monthly_ai_messages_count || 0,
        limit: cabinet?.max_monthly_ai_messages || 100,
        hasReached: cabinet?.has_reached_ai_quota || false,
        canUse: cabinet?.can_use_ai_assistant ?? false,
    });

    const messagesEndRef = useRef(null);
    const inputRef = useRef(null);

    // Mettre à jour les quotas depuis les props partagées Inertia
    useEffect(() => {
        if (cabinet) {
            setQuota({
                used: cabinet.monthly_ai_messages_count || 0,
                limit: cabinet.max_monthly_ai_messages || (cabinet.is_pro ? 100 : null),
                hasReached: cabinet.has_reached_ai_quota || false,
                canUse: cabinet.can_use_ai_assistant ?? !cabinet.is_free,
            });
        }
    }, [cabinet]);

    // Charger l'historique quand le widget s'ouvre
    useEffect(() => {
        if (isOpen && quota.canUse && messages.length === 0) {
            fetchHistory();
        }
    }, [isOpen]);

    // Auto-scroll vers le dernier message
    useEffect(() => {
        if (isOpen) {
            messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }
    }, [messages, isLoading, isOpen]);

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    const fetchHistory = async () => {
        try {
            const token = getCsrfToken();
            const res = await axios.get('/ai-assistant/history', {
                headers: {
                    'Accept': 'application/json',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                withCredentials: true,
            });

            const data = res.data;
            if (data) {
                if (data.messages && data.messages.length > 0) {
                    setMessages(data.messages);
                } else {
                    // Message de bienvenue initial
                    setMessages([
                        {
                            role: 'assistant',
                            content: t("Salam ! Marhaba bikom 👋\n\nJe suis **DentiCare Assistant**, votre copilote IA pour le cabinet **:cabinet** 🇲🇦.\n\nJe peux vous assister en **Darija**, **Français** ou **Arabe** pour :\n• Trouver vos créneaux libres du jour ⏰\n• Rédiger un rappel de RDV WhatsApp en Darija 📲\n• Faire le point sur la salle d'attente 🛋️\n• Préparer des fiches de conseils post-soins 🦷", { cabinet: cabinet?.name || '' }),
                            created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                        },
                    ]);
                }
                if (data.messages_used !== undefined) {
                    setQuota((prev) => ({
                        ...prev,
                        used: data.messages_used,
                        limit: data.messages_limit,
                    }));
                }
            }
        } catch (e) {
            console.error('Failed to fetch AI chat history', e);
        }
    };

    const handleSendMessage = async (textToSend) => {
        const text = (textToSend || inputValue).trim();
        if (!text || isLoading) return;

        if (!quota.canUse) {
            triggerUpgradeModal();
            return;
        }

        const tempUserMsg = {
            role: 'user',
            content: text,
            created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
        };

        setMessages((prev) => [...prev, tempUserMsg]);
        setInputValue('');
        setIsLoading(true);

        try {
            const token = getCsrfToken();
            const response = await axios.post('/ai-assistant/chat', { 
                message: text 
            }, {
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                withCredentials: true,
            });

            const data = response.data;
            if (data?.success) {
                setMessages((prev) => [
                    ...prev,
                    {
                        role: 'assistant',
                        content: data.reply || data.message,
                        created_at: data.created_at || new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                    },
                ]);
                if (data.messages_used !== undefined) {
                    setQuota((prev) => ({
                        ...prev,
                        used: data.messages_used,
                        limit: data.messages_limit,
                        hasReached: data.messages_limit !== null && data.messages_used >= data.messages_limit,
                    }));
                }
            } else if (data?.upgrade_required) {
                triggerUpgradeModal(data.message, data.title);
            } else {
                setMessages((prev) => [
                    ...prev,
                    {
                        role: 'assistant',
                        content: data?.message || t("Une réponse inattendue a été reçue du serveur."),
                        created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                    },
                ]);
            }
        } catch (error) {
            console.error('AI chat error:', error);
            const status = error.response?.status;
            const errData = error.response?.data;
            const serverMessage = errData?.message || errData?.error || error.message;

            if (errData?.upgrade_required) {
                triggerUpgradeModal(serverMessage, errData?.title);
            } else if (status === 419) {
                setMessages((prev) => [
                    ...prev,
                    {
                        role: 'assistant',
                        content: t("⚠️ Erreur 419 (CSRF token mismatch) : La session ou le jeton CSRF a expiré. Veuillez rafraîchir la page."),
                        created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                    },
                ]);
            } else {
                setMessages((prev) => [
                    ...prev,
                    {
                        role: 'assistant',
                        content: `⚠️ ${serverMessage || t("Une erreur est survenue lors de la communication avec l'assistant.")}`,
                        created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                    },
                ]);
            }
        } finally {
            setIsLoading(false);
            setTimeout(() => inputRef.current?.focus(), 100);
        }
    };

    const handleResetConversation = async () => {
        try {
            const token = getCsrfToken();
            await axios.post('/ai-assistant/reset', {}, {
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? { 'X-CSRF-TOKEN': token } : {}),
                },
                withCredentials: true,
            });
            setMessages([
                {
                    role: 'assistant',
                    content: t("Nouvelle discussion commencée ! Comment puis-je vous aider aujourd'hui au cabinet **:cabinet** ?", { cabinet: cabinet?.name || '' }),
                    created_at: new Date().toLocaleTimeString(intlLocale, { hour: '2-digit', minute: '2-digit' }),
                },
            ]);
        } catch (e) {
            console.error('Failed to reset AI conversation', e);
        }
    };

    const handleCopy = (text, idx) => {
        navigator.clipboard.writeText(text);
        setCopiedIndex(idx);
        setTimeout(() => setCopiedIndex(null), 2000);
    };

    const triggerUpgradeModal = (customMsg = null, title = null) => {
        setUpgradeData({
            title: title || t('DentiCare Assistant IA'),
            message: customMsg || t("L'assistant virtuel intelligent DentiCare Assistant est réservé aux formules DentiCare Pro (199 DH) et Clinic (499 DH)."),
        });
        setShowUpgradeModal(true);
    };

    const isArabic = (text) => /[\u0600-\u06FF]/.test(text || '');

    const quickPrompts = [
        t("Créneaux libres aujourd'hui"),
        t("Rédiger un rappel WhatsApp en Darija"),
        t("Résumé de la salle d'attente"),
        t("Conseils post-extraction (FR / Darija)"),
    ];

    return (
        <>
            <UpgradeModal
                show={showUpgradeModal}
                onClose={() => setShowUpgradeModal(false)}
                data={upgradeData}
            />

            {/* Bouton Flottant en bas à droite */}
            <div className="fixed bottom-6 end-6 z-50">
                {!isOpen && (
                    <button
                        type="button"
                        onClick={() => setIsOpen(true)}
                        className="group flex items-center gap-2.5 px-4 py-3 rounded-full bg-gradient-to-r from-[#0f4c5c] to-[#2a9d8f] hover:from-[#146c82] hover:to-[#238276] text-white shadow-xl shadow-[#0f4c5c]/30 hover:shadow-2xl hover:scale-105 active:scale-95 transition-all duration-200"
                        title={t('Ouvrir DentiCare Assistant IA')}
                    >
                        <div className="relative">
                            <span className="text-xl">🦷</span>
                            <span className="absolute -top-1 -end-1 w-2.5 h-2.5 bg-emerald-400 rounded-full border-2 border-white dark:border-slate-900 animate-pulse" />
                        </div>
                        <div className="flex flex-col text-start">
                            <span className="text-xs font-black tracking-wide leading-tight flex items-center gap-1">
                                <span>{t('DentiCare Assistant')}</span>
                                <span className="text-[10px] bg-amber-400 text-slate-950 font-black px-1.5 py-0.2 rounded-full uppercase">{t('IA')}</span>
                            </span>
                            <span className="text-[10px] text-teal-100/90 font-medium leading-tight">
                                {t('Darija • FR • AR')}
                            </span>
                        </div>
                    </button>
                )}
            </div>

            {/* Fenêtre de Chat Flottante */}
            {isOpen && (
                <div className="fixed bottom-6 end-6 z-50 w-96 sm:w-[420px] max-w-[calc(100vw-2rem)] h-[600px] max-h-[85vh] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl rounded-3xl flex flex-col overflow-hidden animate-in fade-in slide-in-from-bottom-5 duration-200">
                    {/* Header */}
                    <div className="p-4 bg-gradient-to-r from-[#0f4c5c] to-[#146c82] text-white flex items-center justify-between shadow-md shrink-0">
                        <div className="flex items-center gap-3">
                            <div className="w-10 h-10 rounded-2xl bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center text-xl shadow-inner">
                                🦷
                            </div>
                            <div>
                                <div className="flex items-center gap-1.5">
                                    <h3 className="font-extrabold text-sm text-white">{t('DentiCare Assistant')}</h3>
                                    <span className="text-[10px] bg-amber-400 text-slate-950 font-black px-1.5 py-0.2 rounded-full">
                                        {t('IA')} 🇲🇦
                                    </span>
                                </div>
                                <div className="flex items-center gap-2 mt-0.5 text-[11px] text-teal-100/90">
                                    <span className="flex items-center gap-1">
                                        <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
                                        <span>{t('En ligne')}</span>
                                    </span>
                                    <span>•</span>
                                    {quota.limit === null ? (
                                        <span className="text-emerald-300 font-bold">{t('Messages Illimités')}</span>
                                    ) : quota.canUse ? (
                                        <span className={quota.hasReached ? "text-amber-300 font-bold" : ""}>
                                            {quota.used} / {quota.limit} {t('msgs')}
                                        </span>
                                    ) : (
                                        <span className="text-amber-300 font-bold">{t('Plan Gratuit')}</span>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center gap-1">
                            {quota.canUse && (
                                <button
                                    type="button"
                                    onClick={handleResetConversation}
                                    title={t('Nouvelle conversation')}
                                    className="p-1.5 rounded-xl hover:bg-white/10 text-white/80 hover:text-white transition"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={() => setIsOpen(false)}
                                className="p-1.5 rounded-xl hover:bg-white/10 text-white/80 hover:text-white transition"
                            >
                                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {/* Zone de contenu principale */}
                    <div className="flex-1 flex flex-col justify-between overflow-hidden relative bg-slate-50/50 dark:bg-slate-950/30">
                        {/* État 1 : Forfait Gratuit (Verrouillé) */}
                        {!quota.canUse ? (
                            <div className="p-6 my-auto text-center">
                                <div className="w-16 h-16 mx-auto rounded-3xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-amber-600 dark:text-amber-400 flex items-center justify-center text-3xl shadow-sm mb-4">
                                    🔒
                                </div>
                                <span className="inline-block px-3 py-1 rounded-full text-xs font-black bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 mb-2">
                                    {t('Fonctionnalité Pro & Clinic')}
                                </span>
                                <h4 className="text-base font-black text-slate-900 dark:text-white">
                                    {t('DentiCare Assistant IA')}
                                </h4>
                                <p className="text-xs text-slate-600 dark:text-slate-400 mt-2 leading-relaxed">
                                    {t("Gagnez du temps au cabinet : analyse des créneaux libres en temps réel, rédaction de rappels WhatsApp en Darija, résumés de salle d'attente et conseils post-opératoires.")}
                                </p>

                                <div className="mt-4 p-3 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-start text-xs space-y-1.5 text-slate-700 dark:text-slate-300">
                                    <div className="flex items-center gap-2">
                                        <span className="text-emerald-500">✓</span>
                                        <span>{t('Rappels WhatsApp en Darija en 1-clic')}</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-emerald-500">✓</span>
                                        <span>{t('Détection instantanée des créneaux libres')}</span>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-emerald-500">✓</span>
                                        <span>{t('100 messages IA / mois sur le forfait Pro')}</span>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    onClick={() => triggerUpgradeModal()}
                                    className="mt-5 w-full py-3 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#238276] text-white font-bold text-xs shadow-md transition"
                                >
                                    {t('Passer à DentiCare Pro (199 DH / mois)')} <span className="inline-block rtl:rotate-180">→</span>
                                </button>
                            </div>
                        ) : (
                            <>
                                {/* État Quota atteint sur Pro */}
                                {quota.hasReached && (
                                    <div className="p-3 bg-amber-50 dark:bg-amber-950/60 border-b border-amber-200 dark:border-amber-800/80 text-amber-900 dark:text-amber-200 text-xs flex items-center justify-between">
                                        <span className="font-medium">⚠️ {t('Quota mensuel de 100 messages atteint.')}</span>
                                        <button
                                            type="button"
                                            onClick={() => triggerUpgradeModal(t("Passez au forfait Clinic pour bénéficier des messages IA illimités."), t("Passer à DentiCare Clinic"))}
                                            className="font-bold underline text-[#0f4c5c] dark:text-[#2a9d8f]"
                                        >
                                            {t('Débloquer Clinic')}
                                        </button>
                                    </div>
                                )}

                                {/* Liste des messages */}
                                <div className="flex-1 overflow-y-auto p-4 space-y-3.5">
                                    {messages.map((msg, idx) => {
                                        const isAssistant = msg.role === 'assistant';
                                        const rtl = isArabic(msg.content);

                                        return (
                                            <div
                                                key={idx}
                                                className={`flex flex-col ${isAssistant ? 'items-start' : 'items-end'}`}
                                            >
                                                <div
                                                    className={`max-w-[88%] p-3.5 rounded-2xl text-xs leading-relaxed shadow-xs relative group ${
                                                        isAssistant
                                                            ? 'bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-200/80 dark:border-slate-700/80 rounded-ss-xs'
                                                            : 'bg-[#0f4c5c] dark:bg-[#2a9d8f] text-white rounded-se-xs'
                                                    } ${rtl ? 'text-right' : 'text-left'}`}
                                                    dir={rtl ? 'rtl' : 'ltr'}
                                                >
                                                    <div className="whitespace-pre-wrap font-sans">
                                                        {msg.content}
                                                    </div>

                                                    <div className={`mt-2 flex items-center gap-2 text-[10px] ${
                                                        isAssistant ? 'text-slate-400 dark:text-slate-500' : 'text-teal-100/70'
                                                    }`}>
                                                        <span>{msg.created_at || ''}</span>

                                                        {isAssistant && (
                                                            <div className="flex items-center gap-1.5 ms-auto">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleCopy(msg.content, idx)}
                                                                    className="px-2 py-0.5 rounded-md hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 font-bold transition flex items-center gap-1"
                                                                >
                                                                    {copiedIndex === idx ? (
                                                                        <span className="text-emerald-600 dark:text-emerald-400">✓ {t('Copié !')}</span>
                                                                    ) : (
                                                                        <span>📋 {t('Copier')}</span>
                                                                    )}
                                                                </button>
                                                            </div>
                                                        )}
                                                    </div>
                                                </div>
                                            </div>
                                        );
                                    })}

                                    {isLoading && (
                                        <div className="flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500 p-2">
                                            <span className="w-2 h-2 rounded-full bg-[#0f4c5c] dark:bg-[#2a9d8f] animate-ping" />
                                            <span>{t('DentiCare Assistant réfléchit...')}</span>
                                        </div>
                                    )}

                                    <div ref={messagesEndRef} />
                                </div>

                                {/* Prompts rapides */}
                                <div className="p-2 border-t border-slate-200/70 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
                                    <div className="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-none">
                                        {quickPrompts.map((prompt, pIdx) => (
                                            <button
                                                key={pIdx}
                                                type="button"
                                                onClick={() => handleSendMessage(prompt)}
                                                disabled={isLoading || quota.hasReached}
                                                className="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-[#0f4c5c]/10 dark:hover:bg-[#2a9d8f]/20 text-slate-700 dark:text-slate-300 hover:text-[#0f4c5c] dark:hover:text-[#2a9d8f] text-[11px] font-semibold whitespace-nowrap transition border border-slate-200 dark:border-slate-700 shrink-0"
                                            >
                                                ✨ {prompt}
                                            </button>
                                        ))}
                                    </div>

                                    {/* Champ de saisie */}
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            handleSendMessage();
                                        }}
                                        className="mt-2 flex items-center gap-2"
                                    >
                                        <input
                                            ref={inputRef}
                                            type="text"
                                            value={inputValue}
                                            onChange={(e) => setInputValue(e.target.value)}
                                            placeholder={t('Posez votre question (Darija / FR / AR)...')}
                                            disabled={isLoading || quota.hasReached}
                                            className="flex-1 text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:border-[#0f4c5c] dark:focus:border-[#2a9d8f] focus:ring-[#0f4c5c] dark:focus:ring-[#2a9d8f] py-2.5 px-3"
                                        />
                                        <button
                                            type="submit"
                                            disabled={isLoading || !inputValue.trim() || quota.hasReached}
                                            className="p-2.5 rounded-xl bg-[#0f4c5c] hover:bg-[#146c82] dark:bg-[#2a9d8f] dark:hover:bg-[#238276] text-white font-bold transition disabled:opacity-40 shadow-xs shrink-0"
                                        >
                                            <svg className="w-4 h-4 transform ltr:rotate-90 rtl:-rotate-90" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </>
                        )}
                    </div>
                </div>
            )}
        </>
    );
}
