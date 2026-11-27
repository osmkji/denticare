<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Feuille de Soins Mutuelle - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 15mm 15mm 18mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            color: #0f172a;
            font-size: 10.5px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-official {
            border: 2px solid #0f4c5c;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 15px;
            background-color: #f8fafc;
        }
        .org-badge {
            float: right;
            background-color: #0f4c5c;
            color: #ffffff;
            font-size: 13px;
            font-weight: bold;
            padding: 6px 14px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
        }
        .doc-subtitle {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .clear {
            clear: both;
        }
        .section-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .section-header {
            font-size: 10px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .table-data {
            width: 100%;
        }
        .table-data td {
            font-size: 10px;
            padding: 3px 0;
            vertical-align: top;
        }
        .label {
            color: #64748b;
            font-weight: normal;
        }
        .value {
            color: #0f172a;
            font-weight: bold;
        }
        .table-acts {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 15px;
        }
        .table-acts th {
            background-color: #f1f5f9;
            color: #0f4c5c;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        .table-acts td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            font-size: 9.5px;
        }
        .table-acts tr:nth-child(even) td {
            background-color: #fafafa;
        }
        .total-row td {
            background-color: #f8fafc !important;
            font-weight: bold;
            border-top: 2px solid #0f4c5c;
        }
        .stamps-grid {
            margin-top: 15px;
        }
        .stamp-box {
            width: 48%;
            float: left;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            height: 90px;
            background-color: #ffffff;
        }
        .stamp-box-right {
            width: 48%;
            float: right;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            height: 90px;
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
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header-official">
        <div class="org-badge">
            {{ strtoupper($patient->insurance_type !== 'none' ? $patient->insurance_type : 'AMO / MUTUELLE') }}
        </div>
        <div>
            <div class="doc-title">Feuille de Soins Médico-Dentaires</div>
            <div class="doc-subtitle">Assurance Maladie Obligatoire & Mutuelles Complémentaires</div>
        </div>
        <div class="clear"></div>
    </div>

    <!-- 1. IDENTIFICATION DU PRATICIEN ET DU CABINET -->
    <div class="section-box">
        <div class="section-header">1. Identification du Praticien & Cabinet Traitant</div>
        <table class="table-data">
            <tr>
                <td style="width: 50%;">
                    <span class="label">Chirurgien-Dentiste :</span>
                    <span class="value">Dr. {{ $dentist->name ?? 'Sophie Martin' }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="label">N° Inscription à l'Ordre :</span>
                    <span class="value">12480 / CNOMD</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Structure :</span>
                    <span class="value">{{ $cabinet->name ?? 'Cabinet Dentaire DentiCare' }}</span>
                </td>
                <td>
                    <span class="label">Identifiant Fiscal / INPE :</span>
                    <span class="value">48920184</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="label">Adresse professionnelle :</span>
                    <span class="value">{{ $cabinet->address ?? '15 Avenue des Champs-Élysées' }}, {{ $cabinet->city ?? 'Paris' }} • Tél : {{ $cabinet->phone ?? '05 22 00 11 22' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- 2. IDENTIFICATION DE L'ASSURÉ ET DU PATIENT -->
    <div class="section-box">
        <div class="section-header">2. Identification de l'Assuré et du Bénéficiaire des Soins</div>
        <table class="table-data">
            <tr>
                <td style="width: 50%;">
                    <span class="label">Nom et Prénom :</span>
                    <span class="value">{{ $patient->full_name }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="label">Organisme de Couverture :</span>
                    <span class="value" style="text-transform: uppercase;">{{ $patient->insurance_type }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">N° Matricule / Immatriculation :</span>
                    <span class="value" style="font-family: monospace;">{{ $patient->insurance_number ?? 'Non renseigné' }}</span>
                </td>
                <td>
                    <span class="label">N° CIN :</span>
                    <span class="value" style="font-family: monospace;">{{ $patient->cin ?? 'Non renseigné' }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Date de naissance :</span>
                    <span class="value">{{ $patient->birth_date ? \Carbon\Carbon::parse($patient->birth_date)->format('d/m/Y') : '—' }} ({{ $patient->age ?? '—' }} ans)</span>
                </td>
                <td>
                    <span class="label">Téléphone :</span>
                    <span class="value">{{ $patient->phone ?? '—' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- 3. ACTES DENTAIRES RÉALISÉS ET HONORAIRES -->
    <div class="section-box" style="margin-bottom: 0;">
        <div class="section-header">3. Relevé des Actes Dentaires Réalisés & Honoraires Perçus</div>
        
        <table class="table-acts">
            <thead>
                <tr>
                    <th style="width: 14%;">Date de Soin</th>
                    <th style="width: 12%;">Dent N°</th>
                    <th style="width: 48%;">Désignation de l'Acte Clinique</th>
                    <th style="width: 12%;">Statut</th>
                    <th style="width: 14%; text-align: right;">Montant (DH)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($completedActs as $act)
                    <tr>
                        <td style="font-family: monospace;">
                            {{ $act->performed_at ? \Carbon\Carbon::parse($act->performed_at)->format('d/m/Y') : ($act->created_at ? $act->created_at->format('d/m/Y') : '—') }}
                        </td>
                        <td style="text-align: center; font-weight: bold; font-family: monospace;">
                            {{ $act->tooth_number ? '#' . $act->tooth_number : 'Arcades' }}
                        </td>
                        <td>
                            <strong>{{ $act->description }}</strong>
                            <div style="font-size: 8.5px; color: #64748b;">Acte conforme NGAP/CCAM dentaire</div>
                        </td>
                        <td style="text-align: center; color: #047857; font-weight: bold;">
                            Réalisé
                        </td>
                        <td style="text-align: right; font-weight: bold; font-family: monospace;">
                            {{ number_format($act->price ?? $act->amount, 2, ',', ' ') }} DH
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 18px; color: #64748b;">
                            Aucun soin réalisé pour ce patient.
                        </td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="4" style="text-align: right; text-transform: uppercase;">
                        Total des Honoraires Praticien Facturés (DH) :
                    </td>
                    <td style="text-align: right; color: #0f4c5c; font-size: 11px; font-family: monospace;">
                        {{ number_format($totalAmount, 2, ',', ' ') }} DH
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 4. ATTESTATION & SIGNATURES -->
    <div class="stamps-grid">
        <div class="stamp-box">
            <div style="font-size: 9.5px; font-weight: bold; color: #0f4c5c;">Signature de l'Assuré / Bénéficiaire</div>
            <div style="font-size: 8px; color: #64748b; margin-top: 2px;">Atteste l'exactitude des soins reçus</div>
        </div>

        <div class="stamp-box-right">
            <div style="font-size: 9.5px; font-weight: bold; color: #0f4c5c;">Cachet & Signature du Médecin Dentiste</div>
            <div style="font-size: 8px; color: #64748b; margin-top: 2px;">Fait à {{ $cabinet->city ?? 'Paris' }}, le {{ \Carbon\Carbon::now()->format('d/m/Y') }}</div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="footer">
        Généré par DentiCare — Logiciel de Gestion pour Cabinets Dentaires
    </div>
</body>
</html>

