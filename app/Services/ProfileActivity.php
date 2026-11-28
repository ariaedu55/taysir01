<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\CaseFinance;
use App\Models\Prospect;
use App\Models\RequestTutorAccess;
use App\Models\ServiceRequest;

final class ProfileActivity
{
    /** @return list<array{string, int, string, string, string}> Libellé, nombre, icône, couleur, lien */
    public static function forAccount(array $account): array
    {
        $id = (int) $account['id'];
        if (!Access::isStaff($account)) {
            $counts = ServiceRequest::countsByStatus($id);
            $path = '/mon-espace/demandes/';
            $cards = [
                ['Mes demandes', array_sum($counts), 'folder', 'blue', $path],
                ['Demandes en cours', self::openCases($counts), 'clock', 'green', $path],
                ['Mes rendez-vous', Appointment::countForUser($id), 'calendar', 'violet', $path . '#rdv-titre'],
            ];
            if ($account['profile'] === 'parent') {
                $cards[] = ['Dossiers partagés avec moi', count(RequestTutorAccess::forParent($id)), 'users', 'amber', $path . '#dossiers-partages'];
            }

            return $cards;
        }

        $cards = [];
        if (Access::peut($account, 'dossiers')) {
            $counts = ServiceRequest::countsScoped($account);
            if (isset(Access::AFFECTATIONS[$account['role']])) {
                $cards[] = ['Dossiers qui me sont confiés', array_sum(ServiceRequest::countsScoped($account, true)), 'folder', 'blue', '/gestion/dossiers/?vue=mes'];
            } else {
                $cards[] = ['Dossiers accessibles', array_sum($counts), 'folder', 'blue', '/gestion/dossiers/'];
            }
            $cards[] = ['Dossiers ouverts dans mon périmètre', self::openCases($counts), 'clock', 'green', '/gestion/dossiers/'];
        }
        if (Access::peut($account, 'prospects')) {
            $stats = Prospect::stats($account);
            $cards[] = ['Prospects dans mon périmètre', (int) $stats['total'], 'target', 'violet', '/gestion/prospects/'];
            if ($account['role'] === 'commerciale') {
                $cards[] = ['Prospects à rappeler', (int) $stats['relances'], 'phone', 'amber', '/gestion/prospects/?vue=relances'];
            } elseif ($account['role'] === 'prospection') {
                $cards[] = ['Prospects à attribuer', (int) $stats['libres'], 'users', 'amber', '/gestion/prospects/?vue=libres'];
            }
        }
        if (Access::peut($account, 'rendez-vous')) {
            $counts = Appointment::countsByStatus($account);
            $cards[] = ['Rendez-vous à confirmer', (int) ($counts['demande'] ?? 0), 'calendar', 'amber', '/gestion/rendez-vous/?statut=demande'];
        }
        if (Access::peut($account, 'finance')) {
            $cards[] = ['Dossiers avec devis', CaseFinance::quoteCount(), 'wallet', 'violet', '/gestion/finance/'];
        }

        return $cards;
    }

    private static function openCases(array $counts): int
    {
        return array_sum(array_diff_key($counts, ['terminee' => true, 'annulee' => true]));
    }
}
