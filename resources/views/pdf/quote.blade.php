<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Devis Dentaire Détaillé - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 18mm 18mm 20mm 18mm;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2.5px solid #0f4c5c;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .cabinet-title {
            font-size: 17px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .cabinet-subtitle {
            font-size: 10.5px;
            color: #2a9d8f;
            font-weight: bold;
            margin-top: 2px;
        }
        .cabinet-info {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 4px;
        }
        .doctor-box {
            text-align: right;
            float: right;
        }
        .doctor-name {
            font-size: 13px;
            font-weight: bold;
            color: #0f4c5c;
        }
        .doctor-title {
            font-size: 9.5px;
            color: #64748b;
        }
        .clear {
            clear: both;
        }
        .quote-banner {
            background-color: #0f4c5c;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
        .quote-title {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .quote-date {
            float: right;
            font-size: 11px;
            font-weight: normal;
        }
        .patient-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 22px;
        }
        .table-acts {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table-acts th {
            background-color: #f1f5f9;
            color: #0f4c5c;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }
        .table-acts td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10.5px;
        }
        .table-acts tr:nth-child(even) td {
            background-color: #fafafa;
        }
        .total-box {
            float: right;
            width: 260px;
            background-color: #f8fafc;
            border: 1.5px solid #0f4c5c;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 25px;
        }
        .total-label {
            font-size: 11px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
        }
        .total-amount {
            font-size: 18px;
            font-weight: bold;
            color: #0f4c5c;
            text-align: right;
            margin-top: 4px;
        }
        .conditions {
            font-size: 9px;
            color: #64748b;
            line-height: 1.4;
            margin-top: 15px;
            padding: 10px 12px;
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
        }
        .agreement-box {
            margin-top: 25px;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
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
            height: 65px;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            margin-top: 6px;
            background-color: #ffffff;
        }
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8.5px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="doctor-box">
            <div class="doctor-name">Dr. {{ $dentist->name ?? 'Sophie Martin' }}</div>
            <div class="doctor-title">Chirurgien-Dentiste</div>
            <div class="doctor-title">N° Inscription Ordre : 12480</div>
        </div>
        <div>
            <div class="cabinet-title">{{ $cabinet->name ?? 'Cabinet Dentaire DentiCare' }}</div>
            <div class="cabinet-subtitle">Soins Dentaires, Chirurgie & Implantologie</div>
            <div class="cabinet-info">
                {{ $cabinet->address ?? '15 Avenue des Champs-Élysées' }} • {{ $cabinet->city ?? 'Paris' }}<br>
                Téléphone : {{ $cabinet->phone ?? '05 22 00 11 22' }}
            </div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="quote-banner">
        <span class="quote-title">PROPOSITION DE PLAN DE TRAITEMENT & DEVIS DENTAIRE</span>
        <span class="quote-date">Date : {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
    </div>

    <div class="patient-card">
        <table style="width: 100%;">
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    <div style="font-size: 13px; font-weight: bold; color: #0f4c5c;">
                        {{ $patient->full_name }}
                    </div>
                    <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                        @if($patient->birth_date)
                            Né(e) le : {{ \Carbon\Carbon::parse($patient->birth_date)->format('d/m/Y') }} ({{ $patient->age }} ans) •
                        @endif
                        Tél : {{ $patient->phone ?? 'Non renseigné' }}
                    </div>
                    @if($patient->address)
                        <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;">
                            Adresse : {{ $patient->address }}
                        </div>
                    @endif
                </td>
                <td style="width: 45%; vertical-align: top; text-align: right; font-size: 10px; color: #475569;">
                    <div><strong>Dossier Patient N° :</strong> #{{ $patient->id }}</div>
                    @if($patient->cin)
                        <div style="margin-top: 2px;"><strong>CIN :</strong> {{ $patient->cin }}</div>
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
                            <strong style="color: #0f4c5c; font-family: monospace;">#{{ $act->tooth_number }}</strong>
                        @else
                            <span style="color: #64748b; font-style: italic;">Arcade</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $act->description }}</strong>
                        @if(!empty($act->clinical_notes))
                            <div style="font-size: 9px; color: #64748b; font-style: italic; margin-top: 1px;">
                                Observations : {{ $act->clinical_notes }}
                            </div>
                        @endif
                    </td>
                    <td style="text-transform: capitalize; color: #475569; font-size: 10px;">
                        {{ $act->act_type }}
                    </td>
                    <td style="text-align: right; font-weight: bold; font-family: monospace; font-size: 11px;">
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
        <table style="width: 100%;">
            <tr>
                <td class="total-label">Nombre d'actes :</td>
                <td style="text-align: right; font-weight: bold;">{{ count($plannedActs) }}</td>
            </tr>
            <tr>
                <td class="total-label" style="padding-top: 6px;">Total Devis (TTC) :</td>
                <td class="total-amount">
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
            <div style="font-size: 10px; font-weight: bold; color: #0f4c5c;">Le Praticien</div>
            <div style="font-size: 8.5px; color: #64748b;">Cachet et Signature</div>
            <div class="sig-box"></div>
        </div>

        <div class="signature-col-right">
            <div style="font-size: 10px; font-weight: bold; color: #0f4c5c;">Accord du Patient</div>
            <div style="font-size: 8.5px; color: #64748b;">Mention manuscrite « Lu et approuvé » + Signature</div>
            <div class="sig-box"></div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="footer">
        Généré par DentiCare — Logiciel de Gestion pour Cabinets Dentaires
    </div>
</body>
</html>
