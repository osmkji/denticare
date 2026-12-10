<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture Honoraires - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 16mm 16mm 20mm 16mm;
        }
        body {
            font-size: 10.5px;
            line-height: 1.45;
        }
        .invoice-title {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .summary-box {
            float: right;
            width: 280px;
            background-color: {{ $branding['brandSoftBg'] }};
            border: 1.5px solid {{ $branding['brandColor'] }};
            border-radius: {{ $branding['templateStyle'] === 'classic' ? '2px' : '8px' }};
            padding: 12px 15px;
            margin-bottom: 18px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 4px 0;
            font-size: 10.5px;
        }
        .summary-divider td {
            border-top: 1px solid {{ $branding['brandBorderSoft'] }};
            padding-top: 7px;
            margin-top: 4px;
        }
        .payments-mini {
            width: 54%;
            float: left;
            font-size: 9.5px;
        }
        .signature-block {
            margin-top: 22px;
            float: right;
            width: 220px;
            text-align: center;
        }
        .signature-frame {
            min-height: 62px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 4px;
            background-color: #ffffff;
            margin-top: 6px;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => false])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => true,
        'showIce' => true,
        'docDateLabel' => 'Facture N° FAC-' . date('Y') . '-' . str_pad($patient->id, 4, '0', STR_PAD_LEFT),
        'rightExtra' => 'Date : ' . \Carbon\Carbon::now()->format('d/m/Y'),
    ])

    <div class="doc-banner">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <span class="invoice-title">FACTURE & RELEVÉ D'HONORAIRES</span>
                </td>
                <td style="text-align: right; font-size: 10px;">
                    Dossier Patient #{{ $patient->id }}
                </td>
            </tr>
        </table>
    </div>

    <div class="patient-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    <div style="font-size: 12.5px; font-weight: bold; color: {{ $branding['brandColor'] }};">
                        {{ $patient->full_name }}
                    </div>
                    <div style="font-size: 9.5px; color: #475569; margin-top: 2px;">
                        Tél : {{ $patient->phone ?? 'Non renseigné' }}
                        @if($patient->address) • {{ $patient->address }} @endif
                    </div>
                </td>
                <td style="width: 45%; vertical-align: top; text-align: right; font-size: 9.5px; color: #475569;">
                    @if($patient->cin)
                        <div><strong>CIN :</strong> <span class="font-mono">{{ $patient->cin }}</span></div>
                    @endif
                    <div style="margin-top: 2px;">
                        <strong>Couverture :</strong>
                        <span style="text-transform: uppercase;">{{ $patient->insurance_type === 'none' ? 'Sans mutuelle' : $patient->insurance_type }}</span>
                        @if($patient->insurance_number) ({{ $patient->insurance_number }}) @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="table-acts">
        <thead>
            <tr>
                <th style="width: 14%;">Date</th>
                <th style="width: 14%;">Dent / Code</th>
                <th style="width: 52%;">Désignation des Soins & Actes Réalisés</th>
                <th style="width: 20%; text-align: right;">Honoraires (DH)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoiceItems as $item)
                <tr>
                    <td class="font-mono" style="color: #475569;">
                        {{ $item['date'] ? \Carbon\Carbon::parse($item['date'])->format('d/m/Y') : '—' }}
                    </td>
                    <td class="font-mono" style="font-weight: bold; color: {{ $branding['brandColor'] }};">
                        {{ $item['reference'] }}
                    </td>
                    <td>
                        <strong>{{ $item['description'] }}</strong>
                        @if(!empty($item['notes']))
                            <div style="font-size: 8.5px; color: #64748b; font-style: italic; margin-top: 1px;">
                                {{ $item['notes'] }}
                            </div>
                        @endif
                    </td>
                    <td class="font-mono" style="text-align: right; font-weight: bold;">
                        {{ number_format($item['amount'], 2, ',', ' ') }} DH
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 18px; color: #64748b;">
                        Aucun acte facturé enregistré pour ce patient.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div>
        @if($payments->isNotEmpty())
            <div class="payments-mini">
                <div style="font-size: 9.5px; font-weight: bold; color: {{ $branding['brandColor'] }}; text-transform: uppercase; margin-bottom: 5px;">
                    Derniers Versements Reçus
                </div>
                <table style="width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0;">
                    @foreach($payments as $p)
                        <tr>
                            <td style="padding: 4px 6px; border-bottom: 1px solid #f1f5f9;">
                                {{ \Carbon\Carbon::parse($p->paid_at)->format('d/m/Y') }}
                            </td>
                            <td style="padding: 4px 6px; border-bottom: 1px solid #f1f5f9; text-transform: capitalize;">
                                {{ $p->payment_method }}
                            </td>
                            <td class="font-mono" style="padding: 4px 6px; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: bold; color: #047857;">
                                {{ number_format($p->amount, 2, ',', ' ') }} DH
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif

        <div class="summary-box">
            <table class="summary-table">
                <tr>
                    <td style="color: #475569;">Total Soins Facturés :</td>
                    <td class="font-mono" style="text-align: right; font-weight: bold; color: #0f172a;">
                        {{ number_format($totalBilled, 2, ',', ' ') }} DH
                    </td>
                </tr>
                <tr>
                    <td style="color: #047857;">Total Encaissé / Payé :</td>
                    <td class="font-mono" style="text-align: right; font-weight: bold; color: #047857;">
                        {{ number_format($totalPaid, 2, ',', ' ') }} DH
                    </td>
                </tr>
                <tr class="summary-divider">
                    <td style="font-weight: bold; text-transform: uppercase; color: {{ $branding['brandColor'] }};">
                        Reliquat Restant Dû :
                    </td>
                    <td class="font-mono" style="text-align: right; font-weight: bold; font-size: 14px; color: {{ $unpaidBalance > 0 ? '#b91c1c' : '#047857' }};">
                        {{ number_format($unpaidBalance, 2, ',', ' ') }} DH
                    </td>
                </tr>
            </table>
        </div>
        <div class="clear"></div>
    </div>

    <div class="signature-block">
        <div style="font-size: 9.5px; font-weight: bold; color: {{ $branding['brandColor'] }};">
            Cachet & Signature du Cabinet
        </div>
        <div class="signature-frame">
            @if(!empty($branding['stampDataUri']))
                <img src="{{ $branding['stampDataUri'] }}" alt="Cachet et signature" class="stamp-img">
            @endif
        </div>
    </div>
    <div class="clear"></div>

    @include('pdf.partials.footer', ['branding' => $branding])
</body>
</html>
