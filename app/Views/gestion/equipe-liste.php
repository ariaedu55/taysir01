<?php
/**
 * Lignes de la liste du personnel (4 colonnes), docs/plan-refonte-affichage.md, étape 6 : la ligne ouvre la modale de
 * modification (rendue une fois pour tous les membres), le bouton « Révoquer » sa modale.
 *
 * @var list<array> $lignes
 * @var int $total, $pageCourante, $pages
 * @var array $postes, $missions, $missionLabels, $me
 */
$familles = ['admin' => 'red', 'secretaire' => 'blue', 'prospection' => 'amber', 'commerciale' => 'amber', 'conseiller' => 'blue', 'orientation' => 'violet', 'traitement' => 'amber', 'comptable' => 'green'];
?>
<?php if ($lignes === []): ?>
    <p class="g-table-vide">Aucun membre pour cette recherche.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Membre</th><th>Rôle</th><th>Dernière connexion</th><th><span class="sr-only">Action</span></th></tr></thead>
        <tbody>
            <?php foreach ($lignes as $m): $id = (int) $m['id']; $soi = $id === (int) $me['id']; ?>
                <tr data-modal="modifier-membre-<?= $id ?>" tabindex="0">
                    <td class="g-cell-main"><div class="g-cell-perso"><?php partial('personnel-avatar', ['membre' => $m, 'taille' => 'sm']); ?><span><strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?><?= $soi ? ' (vous)' : '' ?></strong><small><?= e($m['email']) ?></small></span></div></td>
                    <td data-label="Rôle"><?= g_badge($postes[$m['role']] ?? $m['role'], $familles[$m['role']] ?? 'grey') ?><?php foreach ($missions[$id] ?? [] as $mi): ?> <?= g_badge('+ ' . ($missionLabels[$mi['mission']][0] ?? $mi['mission']), 'violet') ?><?php endforeach; ?></td>
                    <td data-label="Dernière connexion" class="g-nowrap"><?= $m['last_login_at'] ? e(g_date($m['last_login_at'], true)) : '<span class="g-muted">Jamais</span>' ?></td>
                    <td data-label="Action" class="g-actions-ligne">
                        <?php if (!$soi): ?><button class="g-btn g-btn-sm g-btn-warning" type="button" data-modal="revoquer-membre-<?= $id ?>"><?= gestion_icone('lock', 14) ?> Révoquer</button><?php else: ?><span class="g-muted">Votre compte</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'membre']); ?>
