<?php
/**
 * Lignes de la liste des visiteurs : 4 colonnes, la ligne ouvre le détail en modale (docs/plan-refonte-affichage.md).
 *
 * @var array        $liste  {lignes, total, page, pages}
 * @var DateTimeZone $zone
 */
use App\Models\Appointment;
use App\Models\Reception;

$couleurs = ['attente' => 'amber', 'recu' => 'violet', 'termine' => 'grey'];
?>
<?php if ($liste['lignes'] === []): ?>
    <p class="g-table-vide">Aucun visiteur pour cette recherche.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Visiteur</th><th>Type de visite</th><th>Arrivée</th><th>État</th></tr></thead>
        <tbody>
            <?php foreach ($liste['lignes'] as $v): $id = (int) $v['id']; ?>
                <tr data-detail="<?= e(url('/gestion/accueil/' . $id . '/')) ?>" data-detail-id="<?= $id ?>" tabindex="0">
                    <td class="g-cell-main"><div class="g-cell-perso"><span class="g-avatar is-sm is-num is-<?= $v['state'] === 'attente' ? 'ech' : ($v['state'] === 'recu' ? 'ori' : 'neutre') ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($v['first_name'], 0, 1) . mb_substr($v['last_name'], 0, 1))) ?></span><span><strong><?= e($v['first_name'] . ' ' . $v['last_name']) ?></strong><small><?= e($v['phone'] ?: ($v['email'] ?: '—')) ?></small></span></div></td>
                    <td data-label="Type"><?= e(Reception::TYPES[$v['visit_type'] ?? ''] ?? $v['purpose']) ?></td>
                    <td data-label="Arrivée" class="g-nowrap"><?= e(Appointment::local($v['created_at'], $zone, 'd/m · H:i')) ?></td>
                    <td data-label="État"><?= $v['state'] === 'termine' && $v['person_id'] ? g_badge('Terminé · fiche', 'green') : g_badge(Reception::STATES[$v['state']], $couleurs[$v['state']]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $liste['page'], 'pages' => $liste['pages'], 'total' => $liste['total'], 'unite' => 'visite']); ?>
