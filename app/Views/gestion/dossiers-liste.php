<?php
/**
 * Lignes des listes de dossiers (dossiers et pages des services) : 4 colonnes, la ligne ouvre le dossier en modale.
 *
 * @var list<array> $dossiers
 * @var int         $total, $pageCourante, $pages
 * @var array       $titres
 * @var string|null $vue
 */
use App\Models\ServiceRequest;

?>
<?php if ($dossiers === []): ?>
    <p class="g-table-vide"><?= $vue === 'mes' ? 'Aucun dossier ne vous est affecté.' : ($vue === 'a-prendre' ? 'Aucun dossier à prendre.' : 'Aucun dossier pour cette recherche.') ?></p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Client et dossier</th><th>Démarche</th><th>Statut</th><th>Pièces</th></tr></thead>
        <tbody>
            <?php foreach ($dossiers as $r):
                $totalPieces = (int) $r['pieces_total'];
                $recues = (int) $r['pieces_recues'];
                $pct = $totalPieces > 0 ? (int) round(100 * $recues / $totalPieces) : null;
                $aPrendre = g_responsables($r['responsables']) === [];
            ?>
                <tr data-detail="<?= e(url('/gestion/dossiers/' . $r['reference'] . '/')) ?>" data-detail-id="<?= e($r['reference']) ?>" tabindex="0">
                    <td class="g-cell-main"><div class="g-cell-perso"><span class="g-avatar is-sm is-num is-<?= ServiceRequest::statusTone($r['status']) === 'green' ? 'ok' : 'rdv' ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['first_name'], 0, 1) . mb_substr($r['last_name'], 0, 1))) ?></span><span><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong><small><?= e($r['reference']) ?></small></span></div></td>
                    <td data-label="Démarche"><?= e(App\Services\Demarches::libelle($r['service'], $r['destination'], $r['purpose'] ?? null) ?: ($titres[$r['service']] ?? $r['service'])) ?></td>
                    <td data-label="Statut"><?= g_badge(ServiceRequest::statusLabel($r['status'], true), ServiceRequest::statusTone($r['status'])) ?><?= $aPrendre ? ' ' . g_badge('À prendre', 'amber') : '' ?></td>
                    <td data-label="Pièces">
                        <?php if ($pct !== null): ?>
                            <div class="g-progression<?= $pct >= 100 ? ' is-ok' : '' ?>"><span><span style="width: <?= $pct ?>%"></span></span><small><?= $recues ?>/<?= $totalPieces ?></small></div>
                        <?php else: ?><span class="g-muted"><?= (int) $r['document_count'] ?> doc.</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'dossier']); ?>
