<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Devis Dentaire Détaillé - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 16mm 16mm 20mm 16mm;
        }
        body {
            font-size: 10.5px;
            line-height: 1.45;
        }
        .quote-title {
            font-size: 12.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .total-box {
            float: right;
            width: 265px;
            background-color: {{ $branding['brandSoftBg'] }};
            border: 1.5px solid {{ $branding['brandColor'] }};
            border-radius: {{ $branding['templateStyle'] === 'classic' ? '2px' : '8px' }};
            padding: 12px 16px;
            margin-bottom: 20px;
        }
        .total-label {
            font-size: 10.5px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
        }
        .total-amount {
            font-size: 17px;
            font-weight: bold;
            color: {{ $branding['brandColor'] }};
            text-align: right;
            margin-top: 4px;
        }
        .conditions {
            font-size: 9px;
            color: #64748b;
            line-height: 1.4;
            margin-top: 12px;
            padding: 10px 12px;
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
        }
        .agreement-box {
            margin-top: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 14px;
        }
        .signature-col {
            width: 48%;
            float: left;
            text-align: center;
        }
        .signature-col-right {
            width: 48%;
            float: right;
            text-align: center;
        }
        .sig-box {
            min-height: 62px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            margin-top: 6px;
            background-color: #ffffff;
            padding: 4px;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => false])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => true,
        'showIce' => true,
        'docDateLabel' => 'Date : ' . \Carbon\Carbon::now()->translatedFormat('d F Y'),
    ])

    <div class="doc-banner">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <span class="quote-title">PROPOSITION DE PLAN DE TRAITEMENT & DEVIS DENTAIRE</span>
                </td>
                <td style="text-align: right; font-size: 10px;">
                    Dossier #{{ $patient->id }}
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
                        @if($patient->birth_date)
                            Né(e) le : {{ \Carbon\Carbon::parse($patient->birth_date)->format('d/m/Y') }} ({{ $patient->age }} ans) •
                        @endif
                        Tél : {{ $patient->phone ?? 'Non renseigné' }}
                    </div>
                    @if($patient->address)
                        <div style="font-size: 9px; color: #64748b; margin-top: 2px;">
                            Adresse : {{ $patient->address }}
                        </div>
                    @endif
                </td>
                <td style="width: 45%; vertical-align: top; text-align: right; font-size: 9.5px; color: #475569;">
                    <div><strong>Dossier Patient N° :</strong> #{{ $patient->id }}</div>
                    @if($patient->cin)
                        <div style="margin-top: 2px;"><strong>CIN :</strong> <span class="font-mono">{{ $patient->cin }}</span></div>
                    @endif
                    <div style="margin-top: 2px;">
                        <strong>Organisme :</strong>
                        <span style="text-transform: uppercase;">{{ $patient->insurance_type === 'none' ? 'Sans couverture' : $patient->insurance_type }}</span>
                        @if($patient->insurance_number) (N° {{ $patient->insurance_number }}) @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="table-acts">
        <thead>
            <tr>
                <th style="width: 12%;">Dent N°</th>
                <th style="width: 58%;">Désignation des Soins & Actes Dentaires Prévus</th>
                <th style="width: 12%;">Diagnostic</th>
                <th style="width: 18%; text-align: right;">Tarif Prévu (DH)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($plannedActs as $act)
                <tr>
                    <td>
                        @if($act->tooth_number)
                            <strong class="font-mono" style="color: {{ $branding['brandColor'] }};">#{{ $act->tooth_number }}</strong>
                        @else
                            <span style="color: #64748b; font-style: italic;">Arcade</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $act->description }}</strong>
                        @if(($canViewNotes ?? true) && !empty($act->clinical_notes))
                            <div style="font-size: 8.5px; color: #64748b; font-style: italic; margin-top: 1px;">
                                Observations : {{ $act->clinical_notes }}
                            </div>
                        @endif
                    </td>
                    <td style="text-transform: capitalize; color: #475569; font-size: 9.5px;">
                        {{ $act->act_type }}
                    </td>
                    <td class="font-mono" style="text-align: right; font-weight: bold; font-size: 10.5px;">
                        {{ number_format($act->price, 2, ',', ' ') }} DH
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 20px; color: #64748b;">
                        Aucun acte au statut « À faire » enregistré pour ce patient.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td class="total-label">Nombre d'actes :</td>
                <td style="text-align: right; font-weight: bold;">{{ count($plannedActs) }}</td>
            </tr>
            <tr>
                <td class="total-label" style="padding-top: 6px;">Total Devis (TTC) :</td>
                <td class="total-amount font-mono">
                    {{ number_format($totalAmount, 2, ',', ' ') }} DH
                </td>
            </tr>
        </table>
    </div>
    <div class="clear"></div>

    <div class="conditions">
        <strong>Conditions d'application du devis :</strong> Ce devis d'honoraires est valable pour une durée de 3 mois à compter de sa date d'établissement. Il est établi sous réserve des constatations radiologiques et cliniques susceptibles d'être révélées en cours de traitement. Tout changement d'orientation thérapeutique sera préalablement soumis à l'approbation du patient.
    </div>

    <div class="agreement-box">
        <div class="signature-col">
            <div style="font-size: 10px; font-weight: bold; color: {{ $branding['brandColor'] }};">Le Praticien</div>
            <div style="font-size: 8.5px; color: #64748b;">Cachet et Signature</div>
            <div class="sig-box">
                @if(!empty($branding['stampDataUri']))
                    <img src="{{ $branding['stampDataUri'] }}" alt="Cachet et signature" class="stamp-img">
                @endif
            </div>
        </div>

        <div class="signature-col-right">
            <div style="font-size: 10px; font-weight: bold; color: {{ $branding['brandColor'] }};">Accord du Patient</div>
            <div style="font-size: 8.5px; color: #64748b;">Mention manuscrite « Lu et approuvé » + Signature</div>
            <div class="sig-box"></div>
        </div>
        <div class="clear"></div>
    </div>

    @include('pdf.partials.footer', ['branding' => $branding])
</body>
</html>
