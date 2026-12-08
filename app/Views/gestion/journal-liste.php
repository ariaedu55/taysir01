<?php
/**
 * Lignes du journal d'audit (4 colonnes), docs/plan-refonte-affichage.md, étape 6 : la ligne ouvre une modale avec le
 * détail de l'événement (étiquettes, adresse IP), rendue avec les lignes de la page.
 *
 * @var list<array> $lignes
 * @var int   $total, $pageCourante, $pages
 * @var array $actions
 */
use App\Services\Access;

$tons = ['acces_refuse' => 'urgent', 'piece_telechargee' => 'ech', 'affectation' => 'rdv', 'connexion' => 'neutre',
    'poste_change' => 'ori', 'mission_attribuee' => 'ori', 'mission_retiree' => 'ori', 'compte_desactive' => 'neutre', 'compte_reactive' => 'ok', 'membre_ajoute' => 'ok'];
$objets = ['compte' => 'Compte', 'dossier' => 'Dossier', 'personne' => 'Fiche personne', 'prospect' => 'Prospect', 'campagne' => 'Campagne',
    'modele' => 'Modèle', 'export' => 'Export', 'visite' => 'Visite', 'pop-up' => 'Pop-up', 'e-mail' => 'E-mail', 'piece' => 'Pièce'];
$cles = ['action' => 'Action', 'public' => 'Public', 'personne' => 'Personne', 'modele' => 'Modèle', 'conseiller' => 'Conseiller',
    'requirement_id' => 'Pièce attendue', 'document_id' => 'Document', 'fichiers' => 'Fichiers', 'receipt' => 'Reçu', 'ajoutes' => 'Ajoutés',
    'doublons' => 'Doublons', 'avant' => 'Avant', 'apres' => 'Après', 'date' => 'Date', 'canal' => 'Canal', 'dossier' => 'Dossier',
    'lignes' => 'Lignes', 'appareil' => 'Appareil', 'serveur' => 'Serveur', 'resultat' => 'Résultat', 'mode' => 'Mode', 'envoi_reel' => 'Envoi réel'];
$valeur = static fn (mixed $v): string => is_bool($v) ? ($v ? 'oui' : 'non') : (is_scalar($v) ? str_replace(['_', '-'], ' ', (string) $v) : json_encode($v, JSON_UNESCAPED_UNICODE));
$objet = static function (array $l) use ($objets): string {
    $ref = (string) ($l['subject_ref'] ?? '');

    return trim(($objets[$l['subject_type'] ?? ''] ?? ucfirst((string) ($l['subject_type'] ?? ''))) . ' ' . (ctype_digit($ref) ? 'n° ' . $ref : $ref)) ?: '—';
};
$auteur = static fn (array $l): string => $l['first_name'] ? $l['first_name'] . ' ' . $l['last_name'] : 'Visiteur';
?>
<?php if ($lignes === []): ?>
    <p class="g-table-vide">Aucune ligne pour cette recherche.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Date</th><th>Action</th><th>Auteur</th><th>Objet</th></tr></thead>
        <tbody>
            <?php foreach ($lignes as $l): $id = (int) $l['id']; ?>
                <tr data-modal="journal-<?= $id ?>" tabindex="0">
                    <td data-label="Date" class="g-nowrap"><?= e(g_date($l['created_at'], true)) ?></td>
                    <td data-label="Action"><?= g_badge($actions[$l['action']] ?? $l['action'], $tons[$l['action']] ?? 'neutre') ?></td>
                    <td data-label="Auteur"><strong><?= e($auteur($l)) ?></strong></td>
                    <td data-label="Objet"><?= e($objet($l)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($lignes as $l): $id = (int) $l['id']; $detail = json_decode((string) $l['detail'], true) ?: []; ?>
        <?php partial('g-modal-debut', ['id' => 'journal-' . $id, 'titre' => $actions[$l['action']] ?? $l['action'], 'icone' => 'clock']); ?>
        <dl class="g-detail-infos">
            <div><dt>Date</dt><dd><?= e(g_date($l['created_at'], true)) ?></dd></div>
            <div><dt>Auteur</dt><dd><?= e($auteur($l)) ?><?= $l['first_name'] ? ' · ' . e($l['role'] === 'client' ? 'Client' : Access::libelle((string) $l['role'])) : '' ?></dd></div>
            <div><dt>Objet</dt><dd><?= e($objet($l)) ?></dd></div>
            <?php if ($l['ip']): ?><div><dt>Adresse IP</dt><dd><?= e($l['ip']) ?></dd></div><?php endif; ?>
            <?php foreach ($detail as $k => $v): ?><div><dt><?= e($cles[$k] ?? ucfirst(str_replace('_', ' ', (string) $k))) ?></dt><dd><?= e($valeur($v)) ?></dd></div><?php endforeach; ?>
        </dl>
        <div class="g-modal-actions"><button class="g-btn" type="button" data-modal-fermer>Fermer</button></div>
        <?php partial('g-modal-fin'); ?>
    <?php endforeach; ?>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'ligne']); ?>
