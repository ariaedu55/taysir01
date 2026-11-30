<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Destination;
use DateTimeImmutable;

/** Lecture et contrôle des saisies de formulaire (demandes, rendez-vous). */
final class FormInput
{
    /** Pays proposés en suggestion : les destinations Taysir d'abord, puis les plus demandés. */
    private const COUNTRIES = [
        'Sénégal', 'Allemagne', 'Algérie', 'Bénin', 'Burkina Faso', 'Cameroun', 'Chypre', 'Corée du Sud', 'Côte d’Ivoire',
        'Égypte', 'Émirats arabes unis', 'Espagne', 'États-Unis', 'Gabon', 'Gambie', 'Ghana', 'Guinée', 'Guinée-Bissau',
        'Hongrie', 'Inde', 'Irlande', 'Italie', 'Malaisie', 'Mali', 'Mauritanie', 'Niger', 'Nigeria', 'Pays-Bas', 'Pologne',
        'Qatar', 'Roumanie', 'Royaume-Uni', 'Rwanda', 'Suisse', 'Togo', 'Ukraine',
    ];

    public static function text(string $field, int $max = 190): string
    {
        $value = $_POST[$field] ?? '';
        $value = is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : '';

        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }

    /** Texte sur plusieurs lignes (message). */
    public static function multiline(string $field, int $max = 2000): string
    {
        $value = $_POST[$field] ?? '';
        $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
        $value = (string) preg_replace("/\n{3,}/", "\n\n", $value);

        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }

    public static function phone(string $field): string
    {
        return (string) preg_replace('/[^\d+ ]/', '', self::text($field, 30));
    }

    public static function validPhone(string $phone): bool
    {
        return strlen((string) preg_replace('/\D/', '', $phone)) >= 8;
    }

    /**
     * Numéro au format international E.164 (+221771234567), docs/plan-refonte-gestion-3.md, étape 13.
     * Le champ téléphonique (intl-tel-input) envoie déjà ce format ; sans indicatif, un numéro sénégalais à 9 chiffres
     * reçoit +221 et « 00 » devient « + ». Renvoie '' pour un champ vide, null pour un numéro invalide.
     */
    public static function e164(string $phone): ?string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '';
        }
        if (!preg_match('/\A[+0-9(). \-]+\z/', $phone)) {
            return null;
        }
        $digits = (string) preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '+')) {
            $numero = '+' . $digits;
        } elseif (str_starts_with($digits, '00')) {
            $numero = '+' . substr($digits, 2);
        } elseif (strlen($digits) === 9 && preg_match('/\A[37]/', $digits)) {
            $numero = '+221' . $digits;
        } else {
            return null;
        }

        return preg_match('/\A\+[1-9]\d{7,14}\z/', $numero) ? $numero : null;
    }

    /** Date AAAA-MM-JJ valide, ou null. */
    public static function date(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today');
    }

    /** @return list<string> */
    public static function countries(): array
    {
        $names = array_column(Destination::all(), 'name');
        $names[] = 'France';

        return array_values(array_unique([...$names, ...self::COUNTRIES]));
    }

    /** Champ caché anti-robots : rempli seulement par les robots. */
    public static function isBot(): bool
    {
        return trim((string) ($_POST['site_web'] ?? '')) !== '';
    }
}
