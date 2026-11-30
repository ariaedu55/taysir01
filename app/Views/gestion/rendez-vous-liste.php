<?php
/**
 * Lignes de « Tous les rendez-vous » : 4 colonnes, la ligne ouvre la modale de traitement (partials/rdv-traitement.php,
 * rendue une fois pour tous les rendez-vous de la page). docs/plan-refonte-affichage.md, étape 4.
 *
 * @var list<array> $lignes
 * @var int         $total, $pageCourante, $pages
 */
use App\Models\Appointment;

$joursFr = ['', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$quand = static function (array $a) use ($joursFr): string {
    if (!$a['starts_at_utc']) {
        return 'Souhaité le ' . date('d/m', strtotime($a['preferred_date'])) . ($a['preferred_slot'] === 'matin' ? ', matin' : ', après-midi');
    }
    $z = Appointment::zone($a['agency_id'] ? (int) $a['agency_id'] : null);

    return $joursFr[(int) Appointment::local($a['starts_at_utc'], $z, 'N')] . '. ' . Appointment::local($a['starts_at_utc'], $z, 'd/m · H:i');
};
?>
<?php if ($lignes === []): ?>
    <p class="g-table-vide">Aucun rendez-vous pour cette recherche.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Personne</th><th>Date</th><th>Motif</th><th>Statut</th></tr></thead>
        <tbody>
            <?php foreach ($lignes as $a): ?>
                <tr data-modal="rdv-<?= (int) $a['id'] ?>" tabindex="0">
                    <td class="g-cell-main"><div class="g-cell-perso"><span class="g-avatar is-sm is-num is-<?= $a['status'] === 'demande' ? 'ech' : ($a['status'] === 'confirme' ? 'rdv' : 'neutre') ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($a['first_name'], 0, 1) . mb_substr($a['last_name'], 0, 1))) ?></span><span><strong><?= e($a['first_name'] . ' ' . $a['last_name']) ?></strong><small><?= e($a['reference']) ?></small></span></div></td>
                    <td data-label="Date" class="g-nowrap"><?= e($quand($a)) ?></td>
                    <td data-label="Motif"><?= e(Appointment::MOTIVES[$a['motive']] ?? '') ?></td>
                    <td data-label="Statut"><?= g_badge(Appointment::statusLabel($a['status']), Appointment::statusTone($a['status'])) ?><?= $a['needs_reschedule'] ? ' ' . g_badge('À replanifier', 'urgent') : '' ?><?= !$a['assigned_to'] && in_array($a['status'], ['demande', 'confirme'], true) ? ' ' . g_badge('À attribuer', 'amber') : '' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'rendez-vous']); ?>
