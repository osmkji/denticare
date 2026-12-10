<?php

namespace App\Services;

use App\Models\Cabinet;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class PdfBrandingService
{
    /**
     * Prépare l'ensemble des variables d'identité visuelle pour un template DomPDF.
     * Inclut les champs traduits en arabe mis en forme pour DomPDF ainsi que le nom nettoyé du praticien.
     */
    public function forCabinet(?Cabinet $cabinet, ?User $dentist = null): array
    {
        $brandColor = $this->sanitizeHex($cabinet?->brand_color, '#0f4c5c');
        $secondaryColor = $this->sanitizeHex($cabinet?->secondary_color, '#2a9d8f');
        $templateStyle = in_array($cabinet?->template_style, ['classic', 'modern', 'minimal'], true)
            ? $cabinet->template_style
            : 'modern';

        $cleanDentistName = self::stripDoctorPrefix($dentist?->name) ?: 'Praticien Titulaire';
        $doctorDisplayName = 'Dr. ' . $cleanDentistName;

        $nameAr = $cabinet?->name_ar;
        $specialtyAr = $cabinet?->specialty_ar;
        $addressAr = $cabinet?->address_ar;
        $cityAr = $cabinet?->city_ar;
        $phone = $cabinet?->phone ?: 'Non renseigné';

        $addressLineAr = trim(
            ($addressAr ?? '')
            . (! empty($addressAr) && ! empty($cityAr) ? ' • ' : '')
            . ($cityAr ?? '')
        );

        $hasArabicBranding = ! empty(trim(($nameAr ?? '') . ($specialtyAr ?? '') . ($addressAr ?? '') . ($cityAr ?? '')));

        return [
            'brandColor' => $brandColor,
            'secondaryColor' => $secondaryColor,
            'brandSoftBg' => $this->mixWithWhite($brandColor, 0.08),
            'brandBorderSoft' => $this->mixWithWhite($brandColor, 0.25),
            'secondarySoftBg' => $this->mixWithWhite($secondaryColor, 0.10),
            'contrastText' => $this->contrastColor($brandColor),
            'templateStyle' => $templateStyle,
            'logoDataUri' => $this->toDataUri($cabinet?->logo_path),
            'stampDataUri' => $this->toDataUri($cabinet?->stamp_signature_path),
            'cabinetName' => $cabinet?->name ?: 'Cabinet Dentaire DentiCare',
            'specialty' => $cabinet?->specialty ?: 'Chirurgien-Dentiste • Soins & Esthétique Dentaire',
            'dentistName' => $cleanDentistName,
            'doctorDisplayName' => $doctorDisplayName,
            'inpeNumber' => $cabinet?->inpe_number,
            'iceNumber' => $cabinet?->ice_number,
            'phone' => $phone,
            'address' => $cabinet?->address,
            'city' => $cabinet?->city,
            'email' => $cabinet?->email,
            'website' => $cabinet?->website,
            'footer' => $cabinet?->document_footer,
            // Données bilingues arabes (brutes & pré-formatées pour DomPDF)
            'hasArabicBranding' => $hasArabicBranding,
            'nameAr' => $nameAr,
            'specialtyAr' => $specialtyAr,
            'addressAr' => $addressAr,
            'cityAr' => $cityAr,
            'nameArPdf' => ArabicPdfShaper::shape($nameAr),
            'specialtyArPdf' => ArabicPdfShaper::shape($specialtyAr),
            'addressLineArPdf' => ArabicPdfShaper::shape($addressLineAr),
            'phoneArPdf' => ArabicPdfShaper::shape('الهاتف : ' . $phone),
        ];
    }

    /**
     * Nettoie tout préfixe "Dr." / "Dr" / "Docteur" redondant en début de nom.
     */
    public static function stripDoctorPrefix(?string $name): string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return '';
        }

        return trim((string) preg_replace('/^(?:(?:docteur|dr\.?)\s+)+/iu', '', $trimmed));
    }

    /**
     * Valide un code couleur hexadécimal (#RRGGBB).
     */
    public function sanitizeHex(?string $color, string $fallback): string
    {
        if (is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            return strtolower($color);
        }

        return $fallback;
    }

    /**
     * Mélange une couleur hexadécimale avec du blanc pour produire un fond pastel compatible DomPDF.
     */
    public function mixWithWhite(string $hex, float $weight = 0.1): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#f8fafc';
        }

        $r = (int) round(hexdec(substr($hex, 0, 2)) * $weight + 255 * (1 - $weight));
        $g = (int) round(hexdec(substr($hex, 2, 2)) * $weight + 255 * (1 - $weight));
        $b = (int) round(hexdec(substr($hex, 4, 2)) * $weight + 255 * (1 - $weight));

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Retourne une couleur de texte contrastée (#ffffff ou #0f172a) selon la luminance du fond.
     */
    public function contrastColor(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#ffffff';
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.65 ? '#0f172a' : '#ffffff';
    }

    /**
     * Encode une image stockée sur le disque 'public' en Data URI sécurisé pour DomPDF.
     */
    public function toDataUri(?string $path): ?string
    {
        if (empty($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $content = Storage::disk('public')->get($path);
        if (empty($content)) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => null,
        };

        if ($mime === null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detected = $finfo ? finfo_buffer($finfo, $content) : null;
            if ($finfo) {
                finfo_close($finfo);
            }
            if (in_array($detected, ['image/png', 'image/jpeg', 'image/gif'], true)) {
                $mime = $detected;
            }
        }

        if ($mime === null) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($content);
    }
}
