<?php
/**
 * Conversion d'un montant numérique en lettres (français + arabe).
 *
 * Obligation légale au Maroc pour les factures.
 * Gère les dirhams marocains (MAD) et les centimes.
 *
 * Exemples :
 *   3264.00 → "Trois mille deux cent soixante-quatre dirhams"
 *   1500.50 → "Mille cinq cents dirhams et cinquante centimes"
 */
class MoneyConverter
{
    /**
     * Convertit un montant en lettres (français).
     *
     * @param float  $amount   Montant à convertir
     * @param string $currency Devise (par défaut MAD)
     * @return string
     */
    public static function toFrench(float $amount, string $currency = 'MAD'): string
    {
        $amount = round($amount, 2);
        $integerPart = (int)floor($amount);
        $decimalPart = (int)round(($amount - $integerPart) * 100);

        $currencyName = self::getCurrencyName($currency);
        $centimeName = self::getCentimeName($currency);

        $words = self::numberToFrenchWords($integerPart);
        $result = ucfirst($words) . ' ' . $currencyName;

        if ($decimalPart > 0) {
            $result .= ' et ' . self::numberToFrenchWords($decimalPart) . ' ' . $centimeName;
        }

        return $result;
    }

    /**
     * Convertit un montant en lettres (arabe).
     */
    public static function toArabic(float $amount, string $currency = 'MAD'): string
    {
        $amount = round($amount, 2);
        $integerPart = (int)floor($amount);
        $decimalPart = (int)round(($amount - $integerPart) * 100);

        $currencyNameAr = $currency === 'MAD' ? 'درهم' : ($currency === 'EUR' ? 'يورو' : ($currency === 'USD' ? 'دولار' : $currency));
        $centimeNameAr = $currency === 'MAD' ? 'سنتيم' : 'سنت';

        $words = self::numberToArabicWords($integerPart);
        $result = $words . ' ' . $currencyNameAr;

        if ($decimalPart > 0) {
            $result .= ' و ' . self::numberToArabicWords($decimalPart) . ' ' . $centimeNameAr;
        }

        return $result;
    }

    /**
     * Méthode principale recommandée : retourne FR + AR.
     */
    public static function toLetters(float $amount, string $currency = 'MAD', string $lang = 'fr'): string
    {
        if ($lang === 'ar') {
            return self::toArabic($amount, $currency);
        }
        return self::toFrench($amount, $currency);
    }

    // -------------------------------------------------------------------
    // Internes — Français
    // -------------------------------------------------------------------

    private static function numberToFrenchWords(int $n): string
    {
        if ($n === 0) return 'zéro';
        if ($n < 0) return 'moins ' . self::numberToFrenchWords(-$n);

        $units = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
                  'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
                  'dix-sept', 'dix-huit', 'dix-neuf'];
        $tens = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];

        if ($n < 20) {
            return $units[$n];
        }

        if ($n < 100) {
            $t = (int)($n / 10);
            $u = $n % 10;

            if ($t === 7 || $t === 9) {
                // 71 = soixante et onze, 91 = quatre-vingt-onze
                $base = $tens[$t];
                $rest = $u + 10;
                if ($t === 7 && $rest === 11) {
                    return $base . ' et ' . $units[$rest];
                }
                return $base . '-' . $units[$rest];
            }

            if ($u === 0) {
                $w = $tens[$t];
                if ($t === 8) $w .= 's'; // quatre-vingts
                return $w;
            }

            if ($u === 1 && $t !== 8) {
                return $tens[$t] . ' et ' . $units[$u];
            }

            return $tens[$t] . '-' . $units[$u];
        }

        if ($n < 1000) {
            $h = (int)($n / 100);
            $rest = $n % 100;
            $hundredsWord = ($h === 1 ? '' : $units[$h] . ' ') . 'cent';
            if ($rest === 0) {
                if ($h > 1) $hundredsWord .= 's'; // deux cents, trois cents
                return $hundredsWord;
            }
            return $hundredsWord . ' ' . self::numberToFrenchWords($rest);
        }

        if ($n < 1000000) {
            $thousands = (int)($n / 1000);
            $rest = $n % 1000;
            $thWord = ($thousands === 1 ? 'mille' : self::numberToFrenchWords($thousands) . ' mille');
            if ($rest === 0) return $thWord;
            return $thWord . ' ' . self::numberToFrenchWords($rest);
        }

        if ($n < 1000000000) {
            $millions = (int)($n / 1000000);
            $rest = $n % 1000000;
            $mWord = ($millions === 1 ? 'un million' : self::numberToFrenchWords($millions) . ' millions');
            if ($rest === 0) return $mWord;
            return $mWord . ' ' . self::numberToFrenchWords($rest);
        }

        $milliards = (int)($n / 1000000000);
        $rest = $n % 1000000000;
        $mdWord = ($milliards === 1 ? 'un milliard' : self::numberToFrenchWords($milliards) . ' milliards');
        if ($rest === 0) return $mdWord;
        return $mdWord . ' ' . self::numberToFrenchWords($rest);
    }

    // -------------------------------------------------------------------
    // Internes — Arabe (simplifié, suffisant pour usage facturation)
    // -------------------------------------------------------------------

    private static function numberToArabicWords(int $n): string
    {
        if ($n === 0) return 'صفر';
        if ($n < 0) return 'ناقص ' . self::numberToArabicWords(-$n);

        $units = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة',
                  'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر',
                  'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
        $tens = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];

        if ($n < 20) {
            return $units[$n];
        }

        if ($n < 100) {
            $t = (int)($n / 10);
            $u = $n % 10;
            if ($u === 0) return $tens[$t];
            return $units[$u] . ' و' . $tens[$t];
        }

        if ($n < 1000) {
            $h = (int)($n / 100);
            $rest = $n % 100;
            $hWord = ($h === 1) ? 'مائة' : (($h === 2) ? 'مائتان' : $units[$h] . ' مائة');
            if ($rest === 0) return $hWord;
            return $hWord . ' و' . self::numberToArabicWords($rest);
        }

        if ($n < 1000000) {
            $th = (int)($n / 1000);
            $rest = $n % 1000;
            $thWord = ($th === 1) ? 'ألف' : (($th === 2) ? 'ألفان' : self::numberToArabicWords($th) . ' آلاف');
            if ($rest === 0) return $thWord;
            return $thWord . ' و' . self::numberToArabicWords($rest);
        }

        // Millions et plus (simplifié)
        $millions = (int)($n / 1000000);
        $rest = $n % 1000000;
        $mWord = ($millions === 1) ? 'مليون' : self::numberToArabicWords($millions) . ' ملايين';
        if ($rest === 0) return $mWord;
        return $mWord . ' و' . self::numberToArabicWords($rest);
    }

    // -------------------------------------------------------------------
    // Devises
    // -------------------------------------------------------------------

    private static function getCurrencyName(string $currency): string
    {
        $map = [
            'MAD' => 'dirhams',
            'EUR' => 'euros',
            'USD' => 'dollars',
            'GBP' => 'livres sterling',
        ];
        return $map[$currency] ?? strtolower($currency);
    }

    private static function getCentimeName(string $currency): string
    {
        $map = [
            'MAD' => 'centimes',
            'EUR' => 'centimes',
            'USD' => 'cents',
            'GBP' => 'pence',
        ];
        return $map[$currency] ?? 'centimes';
    }
}
