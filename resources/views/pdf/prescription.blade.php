<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ordonnance Médicale - {{ $patient->full_name }}</title>
    <style>
        @page {
            size: a5 portrait;
            margin: 12mm 13mm 16mm 13mm;
        }
        body {
            font-size: 10.5px;
            line-height: 1.4;
        }
        .prescription-title {
            font-size: 12.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .medications-list {
            margin-top: 8px;
            margin-bottom: 24px;
        }
        .medication-item {
            margin-bottom: 12px;
            padding-left: 9px;
            border-left: 3px solid {{ $branding['secondaryColor'] }};
        }
        .medication-name {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .medication-posology {
            font-size: 10px;
            color: #334155;
            margin-top: 2px;
        }
        .medication-notes {
            font-size: 8.5px;
            color: #64748b;
            font-style: italic;
            margin-top: 1px;
        }
        .signature-section {
            margin-top: 18px;
            float: right;
            width: 175px;
            text-align: center;
        }
        .signature-box {
            min-height: 55px;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 4px;
            padding-bottom: 2px;
        }
        .signature-label {
            font-size: 8.5px;
            color: #64748b;
            font-weight: bold;
            text-transform: uppercase;
        }
    </style>
    @include('pdf.partials.branding-css', ['branding' => $branding, 'compact' => true])
</head>
<body>
    @include('pdf.partials.letterhead', [
        'branding' => $branding,
        'showInpe' => true,
        'showIce' => false,
        'bilingual' => true,
        'docDateLabel' => 'Le ' . \Carbon\Carbon::parse($prescription->prescribed_at ?? now())->translatedFormat('d F Y'),
    ])

    <div class="patient-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <span style="font-size: 11.5px; font-weight: bold; color: {{ $branding['brandColor'] }};">{{ $patient->full_name }}</span>
                    @if($patient->age)
                        <span style="font-size: 9.5px; color: #64748b;">({{ $patient->age }} ans)</span>
                    @endif
                </td>
                <td style="text-align: right; font-size: 9.5px; color: #475569;">
                    @if($patient->cin)
                        <strong>CIN :</strong> <span class="font-mono">{{ $patient->cin }}</span>
                    @endif
                </td>
            </tr>
        </table>
        @if(!empty(trim($patient->allergies ?? '')))
            <div style="margin-top: 4px; font-size: 8.5px; color: #b91c1c; font-weight: bold;">
                Vigilance Allergies : {{ $patient->allergies }}
            </div>
        @endif
    </div>

    <div class="doc-banner">
        <span class="prescription-title">ORDONNANCE MÉDICALE</span>
    </div>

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
        <div style="font-size: 9px; color: #475569; margin-bottom: 16px; padding: 6px 10px; background: {{ $branding['brandSoftBg'] }}; border-left: 3px solid {{ $branding['brandColor'] }}; border-radius: 4px;">
            <strong>Recommandations :</strong> {{ $prescription->notes }}
        </div>
    @endif

    <div class="signature-section">
        <div class="signature-box">
            @if(!empty($branding['stampDataUri']))
                <img src="{{ $branding['stampDataUri'] }}" alt="Cachet et signature" class="stamp-img">
            @endif
        </div>
        <div class="signature-label">Cachet & Signature du Praticien</div>
    </div>
    <div class="clear"></div>

    @include('pdf.partials.footer', ['branding' => $branding])
</body>
</html>
