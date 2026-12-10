<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu de Paiement N° REC-{{ $payment->id }}</title>
    <style>
        @page {
            size: a5 landscape;
            margin: 10mm 14mm 14mm 14mm;
        }
        body {
            font-size: 10.5px;
            line-height: 1.4;
        }
        .table-info {
            width: 100%;
            border-collapse: collapse;
        }
        .table-info td {
            padding: 3px 0;
            font-size: 10.5px;
        }
        .label {
            color: #64748b;
            width: 34%;
        }
        .value {
            font-weight: bold;
            color: #0f172a;
        }
        .highlight-amount {
            background-color: {{ $branding['secondarySoftBg'] }};
            border: 1.5px solid {{ $branding['secondaryColor'] }};
            border-radius: 8px;
            padding: 7px 14px;
            margin-top: 8px;
            text-align: center;
        }
        .amount-num {
            font-size: 17px;
            font-weight: bold;
            color: {{ $branding['brandColor'] }};
            font-family: 'DejaVu Sans Mono', monospace;
        }
        .balance-box {
            margin-top: 8px;
            font-size: 9.5px;
            color: #475569;
            text-align: right;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => true])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => false,
        'showIce' => true,
        'docDateLabel' => 'REÇU N° REC-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
        'rightExtra' => 'Date : ' . \Carbon\Carbon::parse($payment->paid_at)->format('d/m/Y à H:i'),
    ])

    <div class="patient-box">
        <table class="table-info">
            <tr>
                <td class="label">Reçu de M./Mme :</td>
                <td class="value">{{ $patient->full_name }}</td>
            </tr>
            @if($patient->cin)
            <tr>
                <td class="label">CIN Patient :</td>
                <td class="value font-mono">{{ $patient->cin }}</td>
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
            <span style="font-size: 9.5px; color: {{ $branding['secondaryColor'] }}; font-weight: bold; text-transform: uppercase;">Montant Encaissé (TTC) :</span>
            <div class="amount-num">{{ number_format($payment->amount, 2, ',', ' ') }} DH</div>
        </div>

        <div class="balance-box">
            <span>Total réglé à ce jour : <strong>{{ number_format($patient->total_paid, 2, ',', ' ') }} DH</strong></span> •
            <span>Reliquat restant dû : <strong style="color: {{ $patient->unpaid_balance > 0 ? '#b91c1c' : '#047857' }};">{{ number_format($patient->unpaid_balance, 2, ',', ' ') }} DH</strong></span>
        </div>
    </div>

    <table style="width: 100%; margin-top: 6px; border-collapse: collapse;">
        <tr>
            <td style="font-size: 8.5px; color: #64748b; font-style: italic; vertical-align: bottom;">
                Ce reçu atteste du bon encaissement de la somme susmentionnée.<br>Conservez ce justificatif pour vos démarches mutuelle ou assurance.
            </td>
            <td style="text-align: center; width: 155px; vertical-align: bottom;">
                <div style="min-height: 38px; border-bottom: 1px dashed #cbd5e1; margin-bottom: 3px;">
                    @if(!empty($branding['stampDataUri']))
                        <img src="{{ $branding['stampDataUri'] }}" alt="Cachet" style="max-height: 36px; max-width: 120px; margin: 0 auto; display: block;">
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748b; font-weight: bold; text-transform: uppercase;">Cachet du Cabinet</div>
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer', ['branding' => $branding])
</body>
</html>
