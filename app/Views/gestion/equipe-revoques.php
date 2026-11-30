<?php
/**
 * Personnel révoqué (/gestion/equipe/revoques/), docs/plan-refonte-gestion-5.md, étape 27 : membres désactivés,
 * réintégration, suppression définitive (ou anonymisation si le compte a un historique).
 *
 * @var list<array> $members
 * @var array $postes
 */
$errors = errors();
?>
<div class="g-actions-page">
    <a class="g-btn" href="<?= e(url('/gestion/equipe/')) ?>"><?= gestion_icone('team', 16) ?> Liste du personnel</a>
    <a class="g-btn g-btn-primary" href="<?= e(url('/gestion/equipe/ajouter/')) ?>"><?= gestion_icone('plus', 16) ?> Ajouter un membre</a>
</div>
<p class="g-muted g-explorateur-aide">Un membre révoqué ne peut plus se connecter. Réintégrez-le pour lui rendre l’accès, ou supprimez-le définitivement.</p>

<div class="g-table-wrap">
    <?php if ($members === []): ?>
        <p class="g-table-vide">Aucun membre révoqué.</p>
    <?php else: ?>
        <table class="g-table">
            <thead><tr><th>Membre</th><th>Rôle</th><th>Révoqué le</th><th class="g-sec">Par</th><th>Motif</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($members as $m): $id = (int) $m['id']; ?>
                    <tr>
                        <td class="g-cell-main"><div class="g-cell-perso"><?php partial('personnel-avatar', ['membre' => $m, 'taille' => 'sm']); ?><span><strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong><small><?= e($m['email']) ?></small></span></div></td>
                        <td data-label="Rôle"><?= e($postes[$m['role']] ?? $m['role']) ?></td>
                        <td data-label="Révoqué le"><?= $m['deactivated_at'] ? e(g_date($m['deactivated_at'], true)) : '—' ?></td>
                        <td class="g-sec" data-label="Par"><?= e($m['revoque_par'] ?? '—') ?></td>
                        <td data-label="Motif"><?= e($m['deactivation_reason'] ?: '—') ?><?php if ($e = $errors['member_' . $id] ?? null): ?><p class="g-field-error"><?= e($e) ?></p><?php endif; ?></td>
                        <td data-label="Actions" class="g-actions-ligne">
                            <form method="post" action="<?= e(url('/gestion/equipe/' . $id . '/')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="reintegrer"><button class="g-btn g-btn-sm g-btn-success" type="submit"><?= gestion_icone('check', 14) ?> Réintégrer</button></form>
                            <button class="g-btn g-btn-sm g-btn-danger" type="button" data-modal="supprimer-membre-<?= $id ?>"><?= gestion_icone('close', 14) ?> Supprimer</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php foreach ($members as $m): $id = (int) $m['id']; ?>
    <?php partial('g-modal-debut', ['id' => 'supprimer-membre-' . $id, 'titre' => 'Supprimer ' . $m['first_name'] . ' ' . $m['last_name'], 'icone' => 'alert',
        'intro' => 'Cette action est définitive. Si le membre a un historique (dossiers suivis, règlements saisis, journal), son compte est anonymisé : nom, e-mail, téléphone et photo sont effacés, mais ses actions passées restent tracées.']); ?>
    <form method="post" action="<?= e(url('/gestion/equipe/' . $id . '/')) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="supprimer">
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Annuler</button><button class="g-btn g-btn-danger" type="submit"><?= gestion_icone('close', 15) ?> Supprimer définitivement</button></div>
    </form>
    <?php partial('g-modal-fin'); ?>
<?php endforeach; ?>
