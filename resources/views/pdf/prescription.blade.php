<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ordonnance Médicale - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a5 portrait;
            margin: 15mm 15mm 18mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Arial, sans-serif;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f4c5c;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .cabinet-title {
            font-size: 15px;
            font-weight: bold;
            color: #0f4c5c;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .cabinet-subtitle {
            font-size: 10px;
            color: #2a9d8f;
            font-weight: bold;
            margin-top: 2px;
        }
        .cabinet-info {
            font-size: 9px;
            color: #64748b;
            margin-top: 4px;
        }
        .doctor-box {
            text-align: right;
            float: right;
        }
        .doctor-name {
            font-size: 12px;
            font-weight: bold;
            color: #0f4c5c;
        }
        .doctor-title {
            font-size: 9px;
            color: #64748b;
        }
        .clear {
            clear: both;
        }
        .patient-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 18px;
        }
        .patient-name {
            font-size: 12px;
            font-weight: bold;
            color: #0f4c5c;
        }
        .patient-details {
            font-size: 9.5px;
            color: #475569;
            margin-top: 3px;
        }
        .prescription-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f4c5c;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 15px 0 12px 0;
        }
        .medications-list {
            margin-top: 10px;
            margin-bottom: 30px;
        }
        .medication-item {
            margin-bottom: 14px;
            padding-left: 8px;
            border-left: 3px solid #2a9d8f;
        }
        .medication-name {
            font-size: 11.5px;
            font-weight: bold;
            color: #0f172a;
        }
        .medication-posology {
            font-size: 10.5px;
            color: #334155;
            margin-top: 2px;
        }
        .medication-notes {
            font-size: 9px;
            color: #64748b;
            font-style: italic;
            margin-top: 1px;
        }
        .signature-section {
            margin-top: 25px;
            float: right;
            width: 180px;
            text-align: center;
        }
        .signature-line {
            height: 55px;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 5px;
        }
        .signature-label {
            font-size: 9px;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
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
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="doctor-box">
            <div class="doctor-name">Dr. {{ $dentist->name ?? 'Sophie Martin' }}</div>
            <div class="doctor-title">Chirurgien-Dentiste</div>
            <div class="doctor-title">Ordre National des Médecins Dentistes</div>
            <div class="doctor-title" style="margin-top: 4px; font-weight: bold;">
                Le {{ \Carbon\Carbon::parse($prescription->prescribed_at ?? now())->translatedFormat('d F Y') }}
            </div>
        </div>
        <div>
            <div class="cabinet-title">{{ $cabinet->name ?? 'Cabinet Dentaire DentiCare' }}</div>
            <div class="cabinet-subtitle">Soins Dentaires, Chirurgie & Implantologie</div>
            <div class="cabinet-info">
                {{ $cabinet->address ?? '15 Avenue des Champs-Élysées' }} • {{ $cabinet->city ?? 'Paris' }}<br>
                Tél : {{ $cabinet->phone ?? '05 22 00 11 22' }}
            </div>
        </div>
        <div class="clear"></div>
    </div>

    <div class="patient-box">
        <table style="width: 100%;">
            <tr>
                <td>
                    <span class="patient-name">{{ $patient->full_name }}</span>
                    @if($patient->age)
                        <span style="font-size: 10px; color: #64748b;">({{ $patient->age }} ans)</span>
                    @endif
                </td>
                <td style="text-align: right; font-size: 10px; color: #475569;">
                    @if($patient->cin)
                        <strong>CIN :</strong> {{ $patient->cin }}
                    @endif
                </td>
            </tr>
        </table>
        @if($patient->has_medical_alerts)
            <div style="margin-top: 5px; font-size: 9px; color: #b91c1c; font-weight: bold;">
                Vigilance Fauteuil : {{ $patient->allergies ? 'Allergies : ' . $patient->allergies : '' }} {{ $patient->medical_history ? '• ' . $patient->medical_history : '' }}
            </div>
        @endif
    </div>

    <div class="prescription-title">ORDONNANCE MÉDICALE</div>

    <div class="medications-list">
        @if(!empty($items))
            @foreach($items as $item)
                <div class="medication-item">
                    <div class="medication-name">{{ $item['name'] ?? '' }}</div>
                    <div class="medication-posology">{{ $item['posology'] ?? $item['default_posology'] ?? '' }}</div>
                    @if(!empty($item['instructions']))
                        <div class="medication-notes">{{ $item['instructions'] }}</div>
                    @endif
                </div>
            @endforeach
        @else
            <p style="color: #64748b; font-style: italic;">Aucun médicament renseigné.</p>
        @endif
    </div>

    @if(!empty($prescription->notes))
        <div style="font-size: 9.5px; color: #475569; margin-bottom: 20px; padding: 6px 10px; background: #f1f5f9; border-radius: 6px;">
            <strong>Recommandations :</strong> {{ $prescription->notes }}
        </div>
    @endif

    <div class="signature-section">
        <div class="signature-line"></div>
        <div class="signature-label">Signature & Cachet du Praticien</div>
    </div>

    <div class="footer">
        Généré par DentiCare — Logiciel de Gestion pour Cabinets Dentaires
    </div>
</body>
</html>

