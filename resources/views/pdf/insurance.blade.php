<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Feuille de Soins Mutuelle - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 14mm 18mm 14mm;
        }
        body {
            font-size: 10px;
            line-height: 1.4;
        }
        .section-box {
            border: 1px solid #cbd5e1;
            border-radius: {{ $branding['templateStyle'] === 'classic' ? '2px' : '6px' }};
            padding: 9px 12px;
            margin-bottom: 11px;
        }
        .section-header {
            font-size: 9.5px;
            font-weight: bold;
            color: {{ $branding['brandColor'] }};
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 7px;
            letter-spacing: 0.5px;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
        }
        .table-data td {
            font-size: 9.5px;
            padding: 2.5px 0;
            vertical-align: top;
        }
        .label {
            color: #64748b;
        }
        .value {
            color: #0f172a;
            font-weight: bold;
        }
        .total-row td {
            background-color: {{ $branding['brandSoftBg'] }} !important;
            font-weight: bold;
            border-top: 2px solid {{ $branding['brandColor'] }};
        }
        .stamps-grid {
            margin-top: 12px;
        }
        .stamp-box {
            width: 47%;
            float: left;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            text-align: center;
            min-height: 85px;
            background-color: #ffffff;
        }
        .stamp-box-right {
            width: 47%;
            float: right;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            text-align: center;
            min-height: 85px;
            background-color: #ffffff;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => true])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => true,
        'showIce' => true,
        'docDateLabel' => strtoupper($patient->insurance_type !== 'none' ? $patient->insurance_type : 'AMO / MUTUELLE'),
        'rightExtra' => 'Feuille de Soins Médico-Dentaires',
    ])

    <div class="doc-banner">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="font-size: 12.5px; font-weight: bold; text-transform: uppercase;">
                    FEUILLE DE SOINS MÉDICO-DENTAIRES
                </td>
                <td style="text-align: right; font-size: 9.5px;">
                    Assurance Maladie Obligatoire & Mutuelles Complémentaires
                </td>
            </tr>
        </table>
    </div>

    <!-- 1. IDENTIFICATION DU PRATICIEN ET DU CABINET -->
    <div class="section-box">
        <div class="section-header">1. Identification du Praticien & Cabinet Traitant</div>
        <table class="table-data">
            <tr>
                <td style="width: 50%;">
                    <span class="label">Chirurgien-Dentiste :</span>
                    <span class="value">{{ $branding['doctorDisplayName'] }}</span>
                </td>
                <td style="width: 50%;">
                    <span class="label">N° INPE :</span>
                    <span class="value font-mono">{{ $branding['inpeNumber'] ?: 'Non renseigné' }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Structure :</span>
                    <span class="value">{{ $branding['cabinetName'] }}</span>
                </td>
                <td>
                    <span class="label">ICE / Patente :</span>
                    <span class="value font-mono">{{ $branding['iceNumber'] ?: 'Non renseigné' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="label">Adresse professionnelle :</span>
                    <span class="value">{{ $branding['address'] ?? '—' }}, {{ $branding['city'] ?? '—' }} • Tél : {{ $branding['phone'] }}</span>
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
                    <span class="value font-mono">{{ $patient->insurance_number ?? 'Non renseigné' }}</span>
                </td>
                <td>
                    <span class="label">N° CIN :</span>
                    <span class="value font-mono">{{ $patient->cin ?? 'Non renseigné' }}</span>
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

        <table class="table-acts" style="margin-bottom: 4px;">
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
                        <td class="font-mono">
                            {{ $act->performed_at ? \Carbon\Carbon::parse($act->performed_at)->format('d/m/Y') : ($act->created_at ? $act->created_at->format('d/m/Y') : '—') }}
                        </td>
                        <td class="font-mono" style="text-align: center; font-weight: bold;">
                            {{ $act->tooth_number ? '#' . $act->tooth_number : 'Arcades' }}
                        </td>
                        <td>
                            <strong>{{ $act->description }}</strong>
                            <div style="font-size: 8px; color: #64748b;">Acte conforme NGAP/CCAM dentaire</div>
                        </td>
                        <td style="text-align: center; color: #047857; font-weight: bold;">
                            Réalisé
                        </td>
                        <td class="font-mono" style="text-align: right; font-weight: bold;">
                            {{ number_format($act->price ?? $act->amount, 2, ',', ' ') }} DH
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 16px; color: #64748b;">
                            Aucun soin réalisé pour ce patient.
                        </td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="4" style="text-align: right; text-transform: uppercase;">
                        Total des Honoraires Praticien Facturés (DH) :
                    </td>
                    <td class="font-mono" style="text-align: right; color: {{ $branding['brandColor'] }}; font-size: 10.5px;">
                        {{ number_format($totalAmount, 2, ',', ' ') }} DH
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 4. ATTESTATION & SIGNATURES -->
    <div class="stamps-grid">
        <div class="stamp-box">
            <div style="font-size: 9px; font-weight: bold; color: {{ $branding['brandColor'] }};">Signature de l'Assuré / Bénéficiaire</div>
            <div style="font-size: 8px; color: #64748b; margin-top: 2px;">Atteste l'exactitude des soins reçus</div>
        </div>

        <div class="stamp-box-right">
            <div style="font-size: 9px; font-weight: bold; color: {{ $branding['brandColor'] }};">Cachet & Signature du Médecin Dentiste</div>
            <div style="font-size: 8px; color: #64748b; margin-top: 2px;">Fait à {{ $branding['city'] ?? 'Maroc' }}, le {{ \Carbon\Carbon::now()->format('d/m/Y') }}</div>
            @if(!empty($branding['stampDataUri']))
                <img src="{{ $branding['stampDataUri'] }}" alt="Cachet et signature" style="max-height: 48px; max-width: 130px; margin: 4px auto 0 auto; display: block;">
            @endif
        </div>
        <div class="clear"></div>
    </div>

    @include('pdf.partials.footer', ['branding' => $branding])
</body>
</html>
