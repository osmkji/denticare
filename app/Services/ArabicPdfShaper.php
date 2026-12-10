<?php

namespace App\Services;

class ArabicPdfShaper
{
    /**
     * Table des formes contextuelles arabes (Unicode Presentation Forms-B) :
     * [isolée, finale, initiale, médiane].
     * Les lettres marquées null en initiale/médiane ne se lient pas à la lettre suivante.
     */
    private const GLYPH_MAP = [
        'ء' => ['\u{FE80}', null, null, null],
        'آ' => ['\u{FE81}', '\u{FE82}', null, null],
        'أ' => ['\u{FE83}', '\u{FE84}', null, null],
        'ؤ' => ['\u{FE85}', '\u{FE86}', null, null],
        'إ' => ['\u{FE87}', '\u{FE88}', null, null],
        'ئ' => ['\u{FE89}', '\u{FE8A}', '\u{FE8B}', '\u{FE8C}'],
        'ا' => ['\u{FE8D}', '\u{FE8E}', null, null],
        'ب' => ['\u{FE8F}', '\u{FE90}', '\u{FE91}', '\u{FE92}'],
        'ة' => ['\u{FE93}', '\u{FE94}', null, null],
        'ت' => ['\u{FE95}', '\u{FE96}', '\u{FE97}', '\u{FE98}'],
        'ث' => ['\u{FE99}', '\u{FE9A}', '\u{FE9B}', '\u{FE9C}'],
        'ج' => ['\u{FE9D}', '\u{FE9E}', '\u{FE9F}', '\u{FEA0}'],
        'ح' => ['\u{FEA1}', '\u{FEA2}', '\u{FEA3}', '\u{FEA4}'],
        'خ' => ['\u{FEA5}', '\u{FEA6}', '\u{FEA7}', '\u{FEA8}'],
        'د' => ['\u{FEA9}', '\u{FEAA}', null, null],
        'ذ' => ['\u{FEAB}', '\u{FEAC}', null, null],
        'ر' => ['\u{FEAD}', '\u{FEAE}', null, null],
        'ز' => ['\u{FEAF}', '\u{FEB0}', null, null],
        'س' => ['\u{FEB1}', '\u{FEB2}', '\u{FEB3}', '\u{FEB4}'],
        'ش' => ['\u{FEB5}', '\u{FEB6}', '\u{FEB7}', '\u{FEB8}'],
        'ص' => ['\u{FEB9}', '\u{FEBA}', '\u{FEBB}', '\u{FEBC}'],
        'ض' => ['\u{FEBD}', '\u{FEBE}', '\u{FEBF}', '\u{FEC0}'],
        'ط' => ['\u{FEC1}', '\u{FEC2}', '\u{FEC3}', '\u{FEC4}'],
        'ظ' => ['\u{FEC5}', '\u{FEC6}', '\u{FEC7}', '\u{FEC8}'],
        'ع' => ['\u{FEC9}', '\u{FECA}', '\u{FECB}', '\u{FECC}'],
        'غ' => ['\u{FECD}', '\u{FECE}', '\u{FECF}', '\u{FED0}'],
        'ـ' => ['\u{0640}', '\u{0640}', '\u{0640}', '\u{0640}'],
        'ف' => ['\u{FED1}', '\u{FED2}', '\u{FED3}', '\u{FED4}'],
        'ق' => ['\u{FED5}', '\u{FED6}', '\u{FED7}', '\u{FED8}'],
        'ك' => ['\u{FED9}', '\u{FEDA}', '\u{FEDB}', '\u{FEDC}'],
        'ل' => ['\u{FEDD}', '\u{FEDE}', '\u{FEDF}', '\u{FEE0}'],
        'م' => ['\u{FEE1}', '\u{FEE2}', '\u{FEE3}', '\u{FEE4}'],
        'ن' => ['\u{FEE5}', '\u{FEE6}', '\u{FEE7}', '\u{FEE8}'],
        'ه' => ['\u{FEE9}', '\u{FEEA}', '\u{FEEB}', '\u{FEEC}'],
        'و' => ['\u{FEED}', '\u{FEEE}', null, null],
        'ى' => ['\u{FEEF}', '\u{FEF0}', null, null],
        'ي' => ['\u{FEF1}', '\u{FEF2}', '\u{FEF3}', '\u{FEF4}'],
    ];

    /**
     * Ligatures Lam-Alef : [isolée, finale].
     */
    private const LAM_ALEF_MAP = [
        'آ' => ['\u{FEF5}', '\u{FEF6}'],
        'أ' => ['\u{FEF7}', '\u{FEF8}'],
        'إ' => ['\u{FEF9}', '\u{FEFA}'],
        'ا' => ['\u{FEFB}', '\u{FEFC}'],
    ];

    /**
     * Formate un texte contenant de l'arabe pour un rendu fidèle dans DomPDF (liaison des lettres + ordre visuel RTL).
     */
    public static function shape(?string $text): string
    {
        if (empty($text)) {
            return '';
        }

        // Ne rien modifier s'il n'y a aucun caractère arabe
        if (! preg_match('/\p{Arabic}/u', $text)) {
            return $text;
        }

        $lines = preg_split('/\R/u', $text);
        $shapedLines = array_map([self::class, 'shapeLine'], $lines);

        return implode("\n", $shapedLines);
    }

    /**
     * Traite une ligne unique : découpage bidi simple (segments RTL vs LTR) et mise en forme des glyphes.
     */
    protected static function shapeLine(string $line): string
    {
        // Découpe en séquences : soit du texte LTR (latins/chiffres), soit le reste (arabe/espaces/ponctuation)
        preg_match_all('/[A-Za-z0-9@._+\-\/]+(?:\s+[A-Za-z0-9@._+\-\/]+)*|[^A-Za-z0-9@._+\-\/]+/u', $line, $matches);
        $tokens = $matches[0] ?? [];

        if (empty($tokens)) {
            return '';
        }

        $visualSegments = [];
        foreach ($tokens as $token) {
            if (preg_match('/^[A-Za-z0-9]/u', $token)) {
                $visualSegments[] = $token;
            } else {
                $visualSegments[] = self::shapeArabicSegment($token);
            }
        }

        // En contexte RTL, l'ordre visuel des segments de la gauche vers la droite est inversé
        return implode('', array_reverse($visualSegments));
    }

    /**
     * Applique les ligatures, les formes contextuelles (isolée/initiale/médiane/finale)
     * et inverse l'ordre des caractères pour affichage LTR dans DomPDF.
     */
    protected static function shapeArabicSegment(string $segment): string
    {
        // Supprimer les voyelles/diacritiques (tashkeel) qui casseraient les ligatures dans DomPDF
        $clean = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $segment);
        $chars = preg_split('//u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        $count = count($chars);
        $shaped = [];

        for ($i = 0; $i < $count; $i++) {
            $curr = $chars[$i];
            $prev = $i > 0 ? $chars[$i - 1] : null;
            $next = $i + 1 < $count ? $chars[$i + 1] : null;

            $prevConnects = $prev !== null
                && isset(self::GLYPH_MAP[$prev])
                && self::GLYPH_MAP[$prev][2] !== null;

            // Gestion de la ligature Lam + Alef
            if ($curr === 'ل' && $next !== null && isset(self::LAM_ALEF_MAP[$next])) {
                $ligature = self::LAM_ALEF_MAP[$next][$prevConnects ? 1 : 0];
                $shaped[] = self::decodeUnicodeEscape($ligature);
                $i++; // Sauter l'Alef déjà consommé
                continue;
            }

            if (! isset(self::GLYPH_MAP[$curr])) {
                // Miroir simple des parenthèses en mode RTL
                $shaped[] = match ($curr) {
                    '(' => ')',
                    ')' => '(',
                    '[' => ']',
                    ']' => '[',
                    default => $curr,
                };
                continue;
            }

            $nextConnects = $next !== null && isset(self::GLYPH_MAP[$next]);
            $forms = self::GLYPH_MAP[$curr];

            if ($prevConnects && $nextConnects && $forms[3] !== null) {
                $glyph = $forms[3]; // Médiane
            } elseif ($prevConnects && $forms[1] !== null) {
                $glyph = $forms[1]; // Finale
            } elseif ($nextConnects && $forms[2] !== null) {
                $glyph = $forms[2]; // Initiale
            } else {
                $glyph = $forms[0]; // Isolée
            }

            $shaped[] = self::decodeUnicodeEscape($glyph);
        }

        return implode('', array_reverse($shaped));
    }

    private static function decodeUnicodeEscape(string $escape): string
    {
        return json_decode('"' . str_replace(['\u{', '}'], ['\u', ''], $escape) . '"') ?? $escape;
    }
}
