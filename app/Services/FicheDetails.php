<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Prospect;

/**
 * Informations complémentaires d'un visiteur ou d'un client (formulaires de l'ancien système, lot 6) :
 * stockées en JSON (colonne details de reception_visits et de people), lues et affichées au même endroit.
 */
final class FicheDetails
{
    /** cle => [libellé, type] ; type : texte, tel, date, niveau, zone */
    public const CHAMPS = [
        'parent_phone' => ['Numéro du parent', 'tel'],
        'phone2' => ['Téléphone 2', 'tel'],
        'address' => ['Adresse', 'texte'],
        'city' => ['Ville', 'texte'],
        'profession' => ['Profession', 'texte'],
        'company' => ['Entreprise ou école', 'texte'],
        'study_level' => ['Classe ou niveau d’étude', 'niveau'],
        'school' => ['Établissement', 'texte'],
        'field' => ['Filière demandée', 'texte'],
        'university' => ['Université', 'texte'],
        'destination' => ['Destination', 'texte'],
        'visa_type' => ['Type de visa', 'visa'],
        'visit_date' => ['Date de visite', 'date'],
        'comment' => ['Commentaire', 'zone'],
    ];

    public const VISITEUR = ['parent_phone', 'address', 'profession', 'company', 'study_level', 'comment'];
    public const CLIENT = ['phone2', 'address', 'city', 'profession', 'company', 'study_level', 'school', 'field', 'university', 'destination', 'visa_type', 'visit_date', 'comment'];
    public const VISAS = ['Études', 'Tourisme', 'Affaires', 'Regroupement familial', 'Travail', 'Transit', 'Autre'];

    /** Lit les champs envoyés (seulement ceux demandés), nettoyés ; les téléphones au format international. */
    public static function lire(array $cles): array
    {
        $d = [];
        foreach ($cles as $cle) {
            [, $type] = self::CHAMPS[$cle];
            $v = FormInput::text($cle, $type === 'zone' ? 1000 : 190);
            if ($type === 'tel') {
                $v = FormInput::e164($v) ?? '';
            } elseif ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                $v = '';
            } elseif ($type === 'niveau' && $v !== '' && !in_array($v, Prospect::niveaux(), true)) {
                $v = '';
            } elseif ($type === 'visa' && $v !== '' && !in_array($v, self::VISAS, true)) {
                $v = '';
            }
            if ($v !== '') {
                $d[$cle] = $v;
            }
        }

        return $d;
    }

    public static function json(array $d): ?string
    {
        return $d === [] ? null : json_encode($d, JSON_UNESCAPED_UNICODE);
    }

    public static function decoder(?string $json): array
    {
        $d = $json ? json_decode($json, true) : null;

        return is_array($d) ? array_intersect_key($d, self::CHAMPS) : [];
    }

    /** Libellé => valeur affichable, dans l'ordre des champs. */
    public static function lignes(?string $json): array
    {
        $out = [];
        $d = self::decoder($json);
        foreach (array_intersect_key(self::CHAMPS, $d) as $cle => $def) {
            $v = $d[$cle];
            $out[self::CHAMPS[$cle][0]] = self::CHAMPS[$cle][1] === 'date' ? date('d/m/Y', strtotime((string) $v)) : (string) $v;
        }

        return $out;
    }
}
