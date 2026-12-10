<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bilan Financier - {{ $branding['cabinetName'] }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 15mm 15mm 18mm 15mm;
        }
        body {
            font-size: 10px;
            line-height: 1.4;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 8px -8px 14px -8px;
        }
        .kpi-card {
            width: 25%;
            padding: 9px 10px;
            border-radius: 7px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            font-family: DejaVu Sans Mono, monospace;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: {{ $branding['brandColor'] }};
            border-bottom: 1.5px solid {{ $branding['brandBorderSoft'] }};
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }
        .two-col {
            width: 100%;
            border-collapse: collapse;
        }
        .two-col > tbody > tr > td {
            vertical-align: top;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .data-table th {
            background-color: {{ $branding['brandSoftBg'] }};
            color: {{ $branding['brandColor'] }};
            font-size: 8.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 7px;
            border-bottom: 1px solid {{ $branding['brandBorderSoft'] }};
        }
        .data-table td {
            padding: 5px 7px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 9.2px;
        }
        .text-right { text-align: right; }
        .text-green { color: #047857; }
        .text-red { color: #b91c1c; }
        .text-orange { color: #b45309; }
        .text-brand { color: {{ $branding['brandColor'] }}; }
        .signature-block {
            margin-top: 18px;
            float: right;
            width: 210px;
            text-align: center;
        }
        .signature-frame {
            min-height: 55px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 4px;
            background-color: #ffffff;
            margin-top: 5px;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => false])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => true,
        'showIce' => true,
        'docDateLabel' => 'Bilan : ' . $startDate . ' au ' . $endDate,
        'rightExtra' => 'Édité le : ' . \Carbon\Carbon::now()->format('d/m/Y H:i'),
    ])

    <div class="doc-banner">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <span style="font-size: 12.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px;">
                        BILAN FINANCIER & COMPTABILITÉ DU CABINET
                    </span>
                </td>
                <td style="text-align: right; font-size: 9.5px;">
                    Période : {{ $periodLabel }} ({{ $startDate }} — {{ $endDate }})
                </td>
            </tr>
        </table>
    </div>

    {{-- 4 Cartes KPI --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-card" style="border-top: 3px solid #059669;">
                <div class="kpi-label">Total Recettes</div>
                <div class="kpi-value text-green">{{ number_format($summary['total_revenue'], 2, ',', ' ') }} DH</div>
            </td>
            <td class="kpi-card" style="border-top: 3px solid #dc2626;">
                <div class="kpi-label">Total Dépenses</div>
                <div class="kpi-value text-red">{{ number_format($summary['total_expenses'], 2, ',', ' ') }} DH</div>
            </td>
            <td class="kpi-card" style="border-top: 3px solid {{ $branding['brandColor'] }};">
                <div class="kpi-label">Bénéfice Net</div>
                <div class="kpi-value text-brand">{{ number_format($summary['net_profit'], 2, ',', ' ') }} DH</div>
            </td>
            <td class="kpi-card" style="border-top: 3px solid #d97706;">
                <div class="kpi-label">Reliquats Patients ({{ $summary['unpaid_patients_count'] }})</div>
                <div class="kpi-value text-orange">{{ number_format($summary['total_unpaid'], 2, ',', ' ') }} DH</div>
            </td>
        </tr>
    </table>

    {{-- Ventilation par mode de paiement & Catégories de dépenses --}}
    <table class="two-col">
        <tr>
            <td style="width: 49%; padding-right: 10px;">
                <div class="section-title">Ventilation par Mode de Règlement</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Mode</th>
                            <th class="text-right">Recettes</th>
                            <th class="text-right">Dépenses</th>
                            <th class="text-right">Solde Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($paymentBreakdown as $row)
                            <tr>
                                <td><strong>{{ $row['label'] }}</strong></td>
                                <td class="text-right font-mono text-green">{{ number_format($row['receipts_amount'], 2, ',', ' ') }}</td>
                                <td class="text-right font-mono text-red">{{ number_format($row['expenses_amount'], 2, ',', ' ') }}</td>
                                <td class="text-right font-mono" style="font-weight: bold;">{{ number_format($row['net_amount'], 2, ',', ' ') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 51%; padding-left: 10px;">
                <div class="section-title">Répartition des Dépenses par Catégorie</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Catégorie</th>
                            <th class="text-right">Nb</th>
                            <th class="text-right">Montant (DH)</th>
                            <th class="text-right">Part</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($categoryBreakdown as $cat)
                            @if($cat['amount'] > 0)
                                <tr>
                                    <td>{{ $cat['label'] }}</td>
                                    <td class="text-right font-mono">{{ $cat['count'] }}</td>
                                    <td class="text-right font-mono text-red" style="font-weight: bold;">{{ number_format($cat['amount'], 2, ',', ' ') }}</td>
                                    <td class="text-right font-mono">{{ $cat['percentage'] }} %</td>
                                </tr>
                            @endif
                        @endforeach
                        @if($summary['total_expenses'] <= 0)
                            <tr>
                                <td colspan="4" style="text-align: center; color: #64748b; padding: 12px;">
                                    Aucune dépense enregistrée sur cette période.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    {{-- Détail des Dépenses de la période --}}
    <div class="section-title">Registre des Dépenses de la Période ({{ $expenses->count() }})</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 12%;">Date</th>
                <th style="width: 30%;">Désignation</th>
                <th style="width: 22%;">Fournisseur / Labo</th>
                <th style="width: 18%;">Catégorie</th>
                <th style="width: 18%; text-align: right;">Montant (DH)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($expenses as $expense)
                <tr>
                    <td class="font-mono">{{ $expense->expense_date->format('d/m/Y') }}</td>
                    <td>
                        <strong>{{ $expense->title }}</strong>
                        @if($expense->reference) <span style="color: #64748b;">({{ $expense->reference }})</span> @endif
                    </td>
                    <td>{{ $expense->supplier_name ?? '—' }}</td>
                    <td>{{ \App\Models\Expense::CATEGORIES[$expense->category]['label'] ?? $expense->category }}</td>
                    <td class="text-right font-mono text-red" style="font-weight: bold;">
                        {{ number_format($expense->amount, 2, ',', ' ') }} DH
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748b; padding: 12px;">
                        Aucune dépense enregistrée sur la période sélectionnée.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-block">
        <div style="font-size: 9px; font-weight: bold; color: {{ $branding['brandColor'] }};">
            Visa & Cachet du Praticien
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
