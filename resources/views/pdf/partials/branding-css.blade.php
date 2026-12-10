@php
    $brandColor = $branding['brandColor'] ?? '#0f4c5c';
    $secondaryColor = $branding['secondaryColor'] ?? '#2a9d8f';
    $brandSoftBg = $branding['brandSoftBg'] ?? '#f1f5f9';
    $brandBorderSoft = $branding['brandBorderSoft'] ?? '#cbd5e1';
    $secondarySoftBg = $branding['secondarySoftBg'] ?? '#ecfdf5';
    $contrastText = $branding['contrastText'] ?? '#ffffff';
    $style = $branding['templateStyle'] ?? 'modern';
    $isClassic = $style === 'classic';
    $isMinimal = $style === 'minimal';
@endphp
<style>
    body {
        font-family: {{ $isClassic ? "'DejaVu Serif', Georgia, serif" : "'DejaVu Sans', Arial, sans-serif" }};
        color: #1e293b;
        margin: 0;
        padding: 0;
    }
    .font-mono {
        font-family: 'DejaVu Sans Mono', monospace;
    }
    .arabic-pdf {
        font-family: 'DejaVu Sans', sans-serif !important;
        direction: ltr;
    }
    .clear {
        clear: both;
    }

    /* En-tête adaptable au template_style */
    .doc-header {
        padding-bottom: 12px;
        margin-bottom: 16px;
        @if($isClassic)
            border-bottom: 3px double {{ $brandColor }};
            padding-top: 4px;
        @elseif($isMinimal)
            border-top: 3px solid {{ $brandColor }};
            border-bottom: 1px solid #e2e8f0;
            padding-top: 10px;
        @else
            border-bottom: 2.5px solid {{ $brandColor }};
            background-color: {{ $brandSoftBg }};
            padding: 12px 14px;
            border-radius: 8px;
        @endif
    }

    .cabinet-logo {
        max-height: {{ $compact ?? false ? '38px' : '48px' }};
        max-width: {{ $compact ?? false ? '110px' : '140px' }};
        display: block;
    }

    .cabinet-title {
        font-size: {{ $compact ?? false ? '14px' : '16px' }};
        font-weight: bold;
        color: {{ $brandColor }};
        text-transform: uppercase;
        letter-spacing: {{ $isClassic ? '0.8px' : '0.4px' }};
    }

    .cabinet-subtitle {
        font-size: {{ $compact ?? false ? '9px' : '10px' }};
        color: {{ $secondaryColor }};
        font-weight: bold;
        margin-top: 2px;
    }

    .cabinet-info {
        font-size: {{ $compact ?? false ? '8.5px' : '9px' }};
        color: #475569;
        margin-top: 4px;
        line-height: 1.35;
    }

    .doctor-name {
        font-size: {{ $compact ?? false ? '11.5px' : '12.5px' }};
        font-weight: bold;
        color: {{ $brandColor }};
    }

    .doctor-meta {
        font-size: {{ $compact ?? false ? '8.5px' : '9px' }};
        color: #475569;
        line-height: 1.35;
    }

    /* Bandeaux & cartes */
    .doc-banner {
        @if($isClassic)
            border-top: 1.5px solid {{ $brandColor }};
            border-bottom: 1.5px solid {{ $brandColor }};
            background-color: #ffffff;
            color: {{ $brandColor }};
            padding: 8px 4px;
            text-align: center;
        @elseif($isMinimal)
            border-left: 4px solid {{ $secondaryColor }};
            background-color: #ffffff;
            color: {{ $brandColor }};
            padding: 4px 10px;
        @else
            background-color: {{ $brandColor }};
            color: {{ $contrastText }};
            padding: 8px 14px;
            border-radius: 6px;
        @endif
        margin-bottom: 16px;
    }

    .patient-box {
        @if($isClassic)
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 2px;
        @elseif($isMinimal)
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            border-left: 3px solid {{ $brandColor }};
        @else
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        @endif
        padding: 10px 12px;
        margin-bottom: 16px;
    }

    .table-acts {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 18px;
    }
    .table-acts th {
        @if($isClassic)
            background-color: {{ $brandSoftBg }};
            color: {{ $brandColor }};
            border-top: 1.5px solid {{ $brandColor }};
            border-bottom: 1.5px solid {{ $brandColor }};
        @elseif($isMinimal)
            background-color: #ffffff;
            color: {{ $brandColor }};
            border-bottom: 1.5px solid {{ $brandColor }};
        @else
            background-color: {{ $brandColor }};
            color: {{ $contrastText }};
            border-bottom: 2px solid {{ $secondaryColor }};
        @endif
        font-weight: bold;
        font-size: 9.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 8px 9px;
        text-align: left;
    }
    .table-acts td {
        padding: 8px 9px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 10px;
        vertical-align: top;
    }
    .table-acts tr:nth-child(even) td {
        background-color: {{ $isMinimal ? '#ffffff' : '#fafafa' }};
    }

    .stamp-img {
        max-height: 60px;
        max-width: 150px;
        margin: 4px auto;
        display: block;
    }

    .doc-footer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 8px;
        color: #64748b;
        border-top: 1px solid {{ $isClassic ? $brandColor : '#e2e8f0' }};
        padding-top: 5px;
        line-height: 1.35;
    }
</style>
