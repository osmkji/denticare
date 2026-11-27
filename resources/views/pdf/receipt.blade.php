<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu de Paiement N° REC-{{ $payment->id }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f4c5c;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .cabinet-name {
            font-size: 15px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
        }
        .cabinet-sub {
            font-size: 9px;
            color: #64748b;
        }
        .receipt-badge {
            float: right;
            text-align: right;
        }
        .receipt-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
        }
        .receipt-number {
            font-size: 10px;
            font-mono;
            color: #2a9d8f;
            font-weight: bold;
        }
        .clear {
            clear: both;
        }
        .content-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 15px;
        }
        .table-info {
            width: 100%;
        }
        .table-info td {
            padding: 4px 0;
            font-size: 11px;
        }
        .label {
            color: #64748b;
            width: 35%;
        }
        .value {
            font-weight: bold;
            color: #0f172a;
        }
        .highlight-amount {
            background-color: #ecfdf5;
            border: 1.5px solid #10b981;
            border-radius: 8px;
            padding: 8px 14px;
            margin-top: 10px;
            text-align: center;
        }
        .amount-num {
            font-size: 18px;
            font-weight: bold;
            color: #047857;
            font-family: monospace;
        }
        .balance-box {
            margin-top: 10px;
            font-size: 10px;
            color: #475569;
            text-align: right;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="receipt-badge">
            <div class="receipt-title">REÇU DE RÈGLEMENT</div>
            <div class="receipt-number">N° REC-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</div>
            <div style="font-size: 9px; color: #64748b; margin-top: 2px;">
                Date : {{ \Carbon\Carbon::parse($payment->paid_at)->format('d/m/Y à H:i') }}
            </div>
        </div>
        <div>
            <div class="cabinet-name">{{ $cabinet->name ?? 'Cabinet Dentaire DentiCare' }}</div>
            <div class="cabinet-sub">
                {{ $cabinet->address ?? '15 Avenue des Champs-Élysées' }}, {{ $cabinet->city ?? 'Paris' }}<br>
                Téléphone : {{ $cabinet->phone ?? '05 22 00 11 22' }}
            </div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="content-card">
        <table class="table-info">
            <tr>
                <td class="label">Reçu de M./Mme :</td>
                <td class="value">{{ $patient->full_name }}</td>
            </tr>
            @if($patient->cin)
            <tr>
                <td class="label">CIN Patient :</td>
                <td class="value" style="font-family: monospace;">{{ $patient->cin }}</td>
            </tr>
            @endif
            <tr>
                <td class="label">Mode de règlement :</td>
                <td class="value">
                    @php
                        $methods = [
                            'cash' => 'Espèces au comptoir',
                            'check' => 'Chèque bancaire',
                            'card' => 'Carte Bancaire / TPE',
                            'transfer' => 'Virement bancaire'
                        ];
                    @endphp
                    {{ $methods[$payment->payment_method] ?? ucfirst($payment->payment_method) }}
                    @if($payment->reference) (Réf : {{ $payment->reference }}) @endif
                </td>
            </tr>
            @if($payment->notes)
            <tr>
                <td class="label">Observations :</td>
                <td class="value" style="font-weight: normal; font-style: italic;">{{ $payment->notes }}</td>
            </tr>
            @endif
            <tr>
                <td class="label">Encaissé par :</td>
                <td class="value">{{ $payment->recordedBy->name ?? 'Accueil DentiCare' }}</td>
            </tr>
        </table>

        <div class="highlight-amount">
            <span style="font-size: 10px; color: #047857; font-weight: bold; text-transform: uppercase;">Montant Encaissé (TTC) :</span>
            <div class="amount-num">{{ number_format($payment->amount, 2, ',', ' ') }} DH</div>
        </div>

        <div class="balance-box">
            <span>Total réglé à ce jour : <strong>{{ number_format($patient->total_paid, 2, ',', ' ') }} DH</strong></span> •
            <span>Reliquat restant dû : <strong style="color: {{ $patient->unpaid_balance > 0 ? '#b91c1c' : '#047857' }};">{{ number_format($patient->unpaid_balance, 2, ',', ' ') }} DH</strong></span>
        </div>
    </div>

    <table style="width: 100%; margin-top: 10px;">
        <tr>
            <td style="font-size: 8.5px; color: #64748b; font-style: italic;">
                Ce reçu atteste du bon encaissement de la somme susmentionnée.<br>Conservez ce justificatif pour vos démarches mutuelle ou assurance.
            </td>
            <td style="text-align: right; width: 140px;">
                <div style="font-size: 8.5px; color: #64748b; font-weight: bold; text-transform: uppercase;">Cachet du Cabinet</div>
                <div style="height: 40px; border-bottom: 1px dashed #cbd5e1;"></div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Généré par DentiCare — Logiciel de Gestion pour Cabinets Dentaires
    </div>
</body>
</html>
