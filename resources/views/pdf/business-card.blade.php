@php
    $brandColor = $branding['brandColor'] ?? '#0f4c5c';
    $secondaryColor = $branding['secondaryColor'] ?? '#2a9d8f';
    $brandSoftBg = $branding['brandSoftBg'] ?? '#f1f5f9';
    $contrastText = $branding['contrastText'] ?? '#ffffff';
    $style = $branding['templateStyle'] ?? 'modern';
    $isClassic = $style === 'classic';
    $isMinimal = $style === 'minimal';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Carte de Visite 85x55mm - {{ $branding['cabinetName'] }}</title>
    <style>
        @page {
            size: 85mm 55mm;
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 85mm;
            font-family: {{ $isClassic ? "'DejaVu Serif', Georgia, serif" : "'DejaVu Sans', Arial, sans-serif" }};
            color: #0f172a;
        }
        .card-page {
            width: 85mm;
            height: 54.6mm;
            position: relative;
            overflow: hidden;
        }
        .recto-page {
            page-break-after: always;
        }
        .font-mono {
            font-family: 'DejaVu Sans Mono', monospace;
        }

        /* ===================== STYLE MODERNE ===================== */
        .modern-recto {
            background-color: {{ $brandColor }};
            color: {{ $contrastText }};
        }
        .modern-accent-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2.5mm;
            background-color: {{ $secondaryColor }};
        }
        .modern-corner-accent {
            position: absolute;
            top: 0;
            right: 0;
            width: 14mm;
            height: 14mm;
            background-color: {{ $secondaryColor }};
        }
        .modern-verso-stripe {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 4mm;
            background-color: {{ $brandColor }};
        }
        .modern-verso-substripe {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 4mm;
            width: 1.2mm;
            background-color: {{ $secondaryColor }};
        }

        /* ===================== STYLE CLASSIQUE ===================== */
        .classic-frame {
            position: absolute;
            top: 2.5mm;
            left: 2.5mm;
            right: 2.5mm;
            bottom: 2.5mm;
            border: 0.6mm double {{ $brandColor }};
        }
        .classic-inner-rule {
            width: 18mm;
            height: 0.5mm;
            background-color: {{ $secondaryColor }};
            margin: 2mm auto;
        }

        /* ===================== STYLE MINIMALISTE ===================== */
        .minimal-top-line {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1.5mm;
            background-color: {{ $brandColor }};
        }
        .minimal-bottom-dot {
            position: absolute;
            bottom: 3.5mm;
            right: 5mm;
            width: 8mm;
            height: 0.8mm;
            background-color: {{ $secondaryColor }};
        }

        .logo-card {
            max-height: 13mm;
            max-width: 34mm;
            display: block;
            margin: 0 auto 2.5mm auto;
        }
        .logo-badge-bg {
            display: inline-block;
            background-color: #ffffff;
            padding: 1.5mm 3mm;
            border-radius: 2mm;
            margin-bottom: 2.5mm;
        }
        .logo-badge-bg img {
            max-height: 11mm;
            max-width: 32mm;
            display: block;
        }
    </style>
</head>
<body>
    <!-- ================= PAGE 1 : RECTO ================= -->
    <div class="card-page recto-page {{ $style === 'modern' ? 'modern-recto' : '' }}" style="background-color: {{ $style === 'modern' ? $brandColor : '#ffffff' }};">
        @if($style === 'modern')
            <div class="modern-corner-accent"></div>
            <div class="modern-accent-bar"></div>
        @elseif($style === 'classic')
            <div class="classic-frame"></div>
        @else
            <div class="minimal-top-line"></div>
            <div class="minimal-bottom-dot"></div>
        @endif

        <table style="width: 100%; height: 54.6mm; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: middle; text-align: center; padding: 5mm 7mm;">
                    @if(!empty($branding['logoDataUri']))
                        @if($style === 'modern')
                            <div class="logo-badge-bg">
                                <img src="{{ $branding['logoDataUri'] }}" alt="Logo">
                            </div>
                        @else
                            <img src="{{ $branding['logoDataUri'] }}" alt="Logo" class="logo-card">
                        @endif
                    @endif

                    <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8pt; color: {{ $style === 'modern' ? $contrastText : $brandColor }};">
                        {{ $branding['cabinetName'] }}
                    </div>

                    @if($style === 'classic')
                        <div class="classic-inner-rule"></div>
                    @endif

                    <div style="font-size: 7.5pt; font-weight: bold; margin-top: 1.5mm; letter-spacing: 0.4pt; color: {{ $style === 'modern' ? $secondaryColor : $secondaryColor }};">
                        {{ $branding['specialty'] }}
                    </div>

                    @if(!empty($branding['city']))
                        <div style="font-size: 6.5pt; margin-top: 2.5mm; text-transform: uppercase; letter-spacing: 1pt; color: {{ $style === 'modern' ? $contrastText : '#64748b' }}; opacity: 0.85;">
                            {{ $branding['city'] }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- ================= PAGE 2 : VERSO ================= -->
    <div class="card-page" style="background-color: #ffffff;">
        @if($style === 'modern')
            <div class="modern-verso-stripe"></div>
            <div class="modern-verso-substripe"></div>
        @elseif($style === 'classic')
            <div class="classic-frame"></div>
        @else
            <div class="minimal-top-line"></div>
        @endif

        <div style="padding: {{ $style === 'modern' ? '5.5mm 6mm 5mm 9.5mm' : '6mm 6.5mm 5mm 6.5mm' }};">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 3mm; border-bottom: 0.4mm solid {{ $style === 'classic' ? $brandColor : '#e2e8f0' }}; padding-bottom: 2.5mm;">
                <tr>
                    <td style="vertical-align: top;">
                        <div style="font-size: 10.5pt; font-weight: bold; color: {{ $brandColor }};">
                            {{ $branding['doctorDisplayName'] }}
                        </div>
                        <div style="font-size: 7pt; font-weight: bold; color: {{ $secondaryColor }}; margin-top: 0.5mm;">
                            {{ $branding['specialty'] }}
                        </div>
                    </td>
                    @if(!empty($branding['inpeNumber']))
                        <td style="vertical-align: top; text-align: right; font-size: 6pt; color: #64748b;">
                            INPE<br>
                            <span class="font-mono" style="font-weight: bold; color: #0f172a;">{{ $branding['inpeNumber'] }}</span>
                        </td>
                    @endif
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; font-size: 7.2pt; line-height: 1.5; color: #334155;">
                <tr>
                    <td style="width: 13mm; font-weight: bold; color: {{ $brandColor }}; padding: 0.6mm 0;">Tél :</td>
                    <td style="padding: 0.6mm 0; font-weight: bold; color: #0f172a;">{{ $branding['phone'] }}</td>
                </tr>
                @if(!empty($branding['address']) || !empty($branding['city']))
                    <tr>
                        <td style="font-weight: bold; color: {{ $brandColor }}; padding: 0.6mm 0; vertical-align: top;">Adresse :</td>
                        <td style="padding: 0.6mm 0;">
                            {{ trim(($branding['address'] ?? '') . (!empty($branding['address']) && !empty($branding['city']) ? ', ' : '') . ($branding['city'] ?? '')) }}
                        </td>
                    </tr>
                @endif
                @if(!empty($branding['email']))
                    <tr>
                        <td style="font-weight: bold; color: {{ $brandColor }}; padding: 0.6mm 0;">Email :</td>
                        <td style="padding: 0.6mm 0;">{{ $branding['email'] }}</td>
                    </tr>
                @endif
                @if(!empty($branding['website']))
                    <tr>
                        <td style="font-weight: bold; color: {{ $brandColor }}; padding: 0.6mm 0;">Web :</td>
                        <td style="padding: 0.6mm 0; color: {{ $secondaryColor }}; font-weight: bold;">{{ $branding['website'] }}</td>
                    </tr>
                @endif
            </table>

            <div style="position: absolute; bottom: 4mm; left: {{ $style === 'modern' ? '9.5mm' : '6.5mm' }}; right: 6mm; font-size: 6pt; color: #64748b;">
                Consultation sur rendez-vous
                @if(!empty($branding['cabinetName'])) • {{ $branding['cabinetName'] }} @endif
            </div>
        </div>
    </div>
</body>
</html>
