<?php
/**
 * Lignes de la liste des clients : 4 colonnes, la ligne ouvre la fiche en modale (docs/plan-refonte-affichage.md).
 *
 * @var list<array> $personnes
 * @var int         $total, $pageCourante, $pages
 */
use App\Models\Person;
use App\Services\FicheDetails;

?>
<?php if ($personnes === []): ?>
    <p class="g-table-vide">Aucun client ne correspond dans votre périmètre.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Client</th><th>Profil ou classe</th><th>Dossiers</th><th>Origine</th></tr></thead>
        <tbody>
            <?php foreach ($personnes as $p): $id = (int) $p['id']; $details = FicheDetails::decoder($p['details'] ?? null); ?>
                <tr data-detail="<?= e(url('/gestion/personnes/' . $id . '/')) ?>" data-detail-id="<?= $id ?>" tabindex="0">
                    <td class="g-cell-main"><div class="g-cell-perso">
                        <span class="g-avatar is-sm is-num is-<?= $p['has_account'] ? 'ok' : 'neutre' ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['first_name'], 0, 1) . mb_substr($p['last_name'], 0, 1))) ?></span>
                        <span><strong><?= e($p['first_name'] . ' ' . $p['last_name']) ?></strong><small><?= e($p['phone'] ?: ($p['email'] ?: '—')) ?><?= $p['to_reconcile'] ? ' · à rapprocher' : '' ?></small></span>
                    </div></td>
                    <td data-label="Profil"><?= e($details['study_level'] ?? (Person::PROFILS[$p['profile'] ?? ''] ?? '—')) ?></td>
                    <td data-label="Dossiers"><?= (int) $p['dossiers'] ?></td>
                    <td data-label="Origine"><?= g_badge(Person::ORIGINES[$p['origin']] ?? $p['origin'], match ($p['origin']) { 'prospect' => 'amber', 'visite' => 'violet', default => 'blue' }) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'client']); ?>
