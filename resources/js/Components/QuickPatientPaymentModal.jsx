import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';

export default function QuickPatientPaymentModal({
    show,
    onClose,
    patient,
}) {
    const { data, setData, post, processing, reset, errors } = useForm({
        patient_id: patient.id,
        amount: patient.unpaid_balance > 0 ? patient.unpaid_balance : '400.00',
        payment_method: 'cash',
        paid_at: new Date().toISOString().split('T')[0],
        reference: '',
        notes: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('payments.store'), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Modal show={show} onClose={onClose} maxWidth="md">
            <form onSubmit={handleSubmit} className="p-6 bg-white dark:bg-slate-900 rounded-3xl">
                <div className="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                    <div className="flex items-center gap-2">
                        <span className="text-xl">💰</span>
                        <div>
                            <h3 className="text-base font-black text-[#0f4c5c] dark:text-white">
                                Encaisser un Règlement
                            </h3>
                            <p className="text-xs text-slate-400">
                                Patient : {patient.full_name}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                    >
                        ✕
                    </button>
                </div>

                <div className="mt-5 space-y-4">
                    {/* Rappel du reliquat actuel */}
                    <div className="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs">
                        <span className="text-slate-500 dark:text-slate-400 font-bold">Reliquat restant à payer :</span>
                        <span className={`font-mono font-black text-sm ${
                            patient.unpaid_balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'
                        }`}>
                            {Number(patient.unpaid_balance).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} DH
                        </span>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Montant perçu (DH) *
                        </label>
                        <div className="relative">
                            <input
                                type="number"
                                step="0.01"
                                min="1"
                                required
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                                className="w-full text-sm font-black rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f] pr-12 font-mono"
                            />
                            <span className="absolute right-3 top-2.5 text-xs font-bold text-slate-400">
                                DH
                            </span>
                        </div>
                        {errors.amount && <p className="text-red-500 text-[11px] mt-1">{errors.amount}</p>}
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Mode de paiement *
                        </label>
                        <div className="grid grid-cols-2 gap-2">
                            {[
                                { id: 'cash', label: '💵 Espèces' },
                                { id: 'card', label: '💳 Carte / TPE' },
                                { id: 'check', label: '🏦 Chèque' },
                                { id: 'transfer', label: '🌐 Virement' },
                            ].map((m) => (
                                <button
                                    key={m.id}
                                    type="button"
                                    onClick={() => setData('payment_method', m.id)}
                                    className={`py-2 px-3 rounded-xl text-xs font-bold border transition text-left ${
                                        data.payment_method === m.id
                                            ? 'bg-[#0f4c5c] dark:bg-[#146c82] text-white border-[#0f4c5c] dark:border-[#146c82] shadow-xs'
                                            : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700'
                                    }`}
                                >
                                    {m.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Référence / N° Chèque (Optionnel)
                        </label>
                        <input
                            type="text"
                            value={data.reference}
                            onChange={(e) => setData('reference', e.target.value)}
                            placeholder="Ex: CHQ-445588 ou Ticket TPE"
                            className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Notes & Précisions
                        </label>
                        <input
                            type="text"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            placeholder="Règlement du jour, acompte..."
                            className="w-full text-xs rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-white focus:border-[#2a9d8f] focus:ring-[#2a9d8f]"
                        />
                    </div>
                </div>

                <div className="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-2 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl"
                    >
                        Annuler
                    </button>
                    <button
                        type="submit"
                        disabled={processing}
                        className="px-5 py-2.5 rounded-xl bg-[#0f4c5c] dark:bg-[#146c82] hover:bg-[#0f4c5c]/90 dark:hover:bg-[#146c82]/90 text-white font-bold text-xs shadow-md shadow-[#0f4c5c]/20 transition"
                    >
                        {processing ? 'Enregistrement...' : 'Encaisser & Valider'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

