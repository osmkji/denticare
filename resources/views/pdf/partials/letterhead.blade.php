@php
    $showInpe = $showInpe ?? true;
    $showIce = $showIce ?? false;
    $docDateLabel = $docDateLabel ?? null;
    $rightExtra = $rightExtra ?? null;
    $useBilingual = ($bilingual ?? false) && ($branding['hasArabicBranding'] ?? false);
@endphp
<div class="doc-header">
    @if($useBilingual)
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                {{-- Bloc Gauche (Arabe RTL pré-formaté pour DomPDF) --}}
                <td style="width: {{ !empty($branding['logoDataUri']) ? '39%' : '48%' }}; vertical-align: top; text-align: right; padding-right: 6px;">
                    @if(!empty($branding['nameArPdf']))
                        <div class="cabinet-title arabic-pdf" style="font-size: {{ $compact ?? false ? '12.5px' : '14px' }};">{{ $branding['nameArPdf'] }}</div>
                    @endif
                    @if(!empty($branding['specialtyArPdf']))
                        <div class="cabinet-subtitle arabic-pdf">{{ $branding['specialtyArPdf'] }}</div>
                    @endif
                    <div class="cabinet-info arabic-pdf">
                        @if(!empty($branding['addressLineArPdf']))
                            {{ $branding['addressLineArPdf'] }}<br>
                        @endif
                        {{ $branding['phoneArPdf'] }}
                    </div>
                </td>

                {{-- Logo centré entre le bloc arabe et le bloc français --}}
                @if(!empty($branding['logoDataUri']))
                    <td style="width: 22%; vertical-align: middle; text-align: center; padding: 0 4px;">
                        <img src="{{ $branding['logoDataUri'] }}" alt="Logo" class="cabinet-logo" style="margin: 0 auto;">
                    </td>
                @endif

                {{-- Bloc Droit (Français & Praticien) --}}
                <td style="width: {{ !empty($branding['logoDataUri']) ? '39%' : '52%' }}; vertical-align: top; text-align: right; padding-left: 6px;">
                    <div class="doctor-name">{{ $branding['doctorDisplayName'] }}</div>
                    <div class="cabinet-title" style="font-size: {{ $compact ?? false ? '11.5px' : '13px' }}; margin-top: 1px;">{{ $branding['cabinetName'] }}</div>
                    <div class="cabinet-subtitle">{{ $branding['specialty'] }}</div>
                    <div class="cabinet-info">
                        @if(!empty($branding['address']) || !empty($branding['city']))
                            {{ trim(($branding['address'] ?? '') . (!empty($branding['address']) && !empty($branding['city']) ? ' • ' : '') . ($branding['city'] ?? '')) }}<br>
                        @endif
                        Tél : {{ $branding['phone'] }}
                        @if($showInpe && !empty($branding['inpeNumber']))
                            <br><strong>INPE :</strong> <span class="font-mono">{{ $branding['inpeNumber'] }}</span>
                        @endif
                        @if($showIce && !empty($branding['iceNumber']))
                            <br><strong>ICE :</strong> <span class="font-mono">{{ $branding['iceNumber'] }}</span>
                        @endif
                        @if(!empty($docDateLabel))
                            <div style="margin-top: 3px; font-weight: bold; color: {{ $branding['brandColor'] }};">
                                {{ $docDateLabel }}
                            </div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    @else
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            @if(!empty($branding['logoDataUri']))
                                <td style="vertical-align: middle; padding-right: 10px;">
                                    <img src="{{ $branding['logoDataUri'] }}" alt="Logo" class="cabinet-logo">
                                </td>
                            @endif
                            <td style="vertical-align: middle;">
                                <div class="cabinet-title">{{ $branding['cabinetName'] }}</div>
                                <div class="cabinet-subtitle">{{ $branding['specialty'] }}</div>
                            </td>
                        </tr>
                    </table>
                    <div class="cabinet-info">
                        @if(!empty($branding['address']) || !empty($branding['city']))
                            {{ trim(($branding['address'] ?? '') . (!empty($branding['address']) && !empty($branding['city']) ? ' • ' : '') . ($branding['city'] ?? '')) }}<br>
                        @endif
                        Tél : {{ $branding['phone'] }}
                        @if(!empty($branding['email'])) • {{ $branding['email'] }} @endif
                        @if(!empty($branding['website'])) • {{ $branding['website'] }} @endif
                        @if($showIce && !empty($branding['iceNumber']))
                            <br><strong>ICE / Patente :</strong> <span class="font-mono">{{ $branding['iceNumber'] }}</span>
                        @endif
                    </div>
                </td>
                <td style="width: 40%; vertical-align: top; text-align: right;">
                    <div class="doctor-name">{{ $branding['doctorDisplayName'] }}</div>
                    <div class="doctor-meta">
                        Chirurgien-Dentiste
                        @if($showInpe && !empty($branding['inpeNumber']))
                            <br><strong>INPE :</strong> <span class="font-mono">{{ $branding['inpeNumber'] }}</span>
                        @endif
                        @if($showIce && !$showInpe && !empty($branding['iceNumber']))
                            <br><strong>ICE :</strong> <span class="font-mono">{{ $branding['iceNumber'] }}</span>
                        @endif
                        @if(!empty($docDateLabel))
                            <div style="margin-top: 4px; font-weight: bold; color: {{ $branding['brandColor'] }};">
                                {{ $docDateLabel }}
                            </div>
                        @endif
                        @if(!empty($rightExtra))
                            <div style="margin-top: 2px;">{!! $rightExtra !!}</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    @endif
</div>
