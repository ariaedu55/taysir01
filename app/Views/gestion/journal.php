<?php
/**
 * Journal d'audit (/gestion/journal/, administrateur) : connexions, accès refusés, pièces ouvertes, affectations,
 * changements de poste et missions. docs/gestion-plan.md §8, docs/gestion-phase-1.md (1B).
 *
 * @var list<array> $lignes
 * @var string|null $action
 * @var array       $actions
 */
use App\Services\Access;

$tons = ['acces_refuse' => 'urgent', 'piece_telechargee' => 'ech', 'affectation' => 'rdv', 'connexion' => 'neutre',
    'poste_change' => 'ori', 'mission_attribuee' => 'ori', 'mission_retiree' => 'ori', 'compte_desactive' => 'neutre', 'compte_reactive' => 'ok', 'membre_invite' => 'ok'];
// Lecture humaine : objet en français, détail en étiquettes, adresse IP à part
$objets = ['compte' => 'Compte', 'dossier' => 'Dossier', 'personne' => 'Fiche personne', 'prospect' => 'Prospect', 'campagne' => 'Campagne',
    'modele' => 'Modèle', 'export' => 'Export', 'visite' => 'Visite', 'pop-up' => 'Pop-up', 'e-mail' => 'E-mail', 'piece' => 'Pièce'];
$cles = ['action' => 'Action', 'public' => 'Public', 'personne' => 'Personne', 'modele' => 'Modèle', 'conseiller' => 'Conseiller',
    'requirement_id' => 'Pièce attendue', 'document_id' => 'Document', 'fichiers' => 'Fichiers', 'receipt' => 'Reçu', 'ajoutes' => 'Ajoutés',
    'doublons' => 'Doublons', 'avant' => 'Avant', 'apres' => 'Après', 'date' => 'Date', 'canal' => 'Canal', 'dossier' => 'Dossier',
    'lignes' => 'Lignes', 'appareil' => 'Appareil', 'serveur' => 'Serveur', 'resultat' => 'Résultat', 'mode' => 'Mode', 'envoi_reel' => 'Envoi réel'];
$valeur = static fn (mixed $v): string => is_bool($v) ? ($v ? 'oui' : 'non') : (is_scalar($v) ? str_replace(['_', '-'], ' ', (string) $v) : json_encode($v, JSON_UNESCAPED_UNICODE));
?>
<div class="g-toolbar">
    <div class="g-views" role="group" aria-label="Filtrer par action">
        <a class="g-view-link" href="<?= e(url('/gestion/journal/')) ?>"<?= $action === null ? ' aria-current="true"' : '' ?>>Tout</a>
        <?php foreach (['acces_refuse', 'piece_telechargee', 'affectation', 'connexion'] as $cle): ?>
            <a class="g-view-link" href="<?= e(url('/gestion/journal/?action=' . $cle)) ?>"<?= $action === $cle ? ' aria-current="true"' : '' ?>><?= e($actions[$cle]) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<div class="g-table-wrap">
    <?php if ($lignes === []): ?>
        <p class="g-empty">Aucune ligne pour ce filtre.</p>
    <?php else: ?>
        <table class="g-table g-journal">
            <thead><tr><th>Date</th><th>Action</th><th>Auteur</th><th>Objet</th><th>Détail</th></tr></thead>
            <tbody>
                <?php foreach ($lignes as $l): ?>
                    <?php $detail = json_decode((string) $l['detail'], true) ?: []; ?>
                    <tr>
                        <td><?= e(g_date($l['created_at'], true)) ?></td>
                        <td><span class="g-badge is-<?= e($tons[$l['action']] ?? 'neutre') ?>"><span class="g-dot"></span><?= e($actions[$l['action']] ?? $l['action']) ?></span></td>
                        <td data-label="Auteur" class="g-journal-auteur"><?= $l['first_name'] ? '<strong>' . e($l['first_name'] . ' ' . $l['last_name']) . '</strong><small class="g-muted">' . e($l['role'] === 'client' ? 'Client' : Access::libelle((string) $l['role'])) . '</small>' : '<span class="g-muted">Visiteur</span>' ?></td>
                        <td data-label="Objet"><?php $ref = (string) ($l['subject_ref'] ?? ''); ?><?= e(trim(($objets[$l['subject_type'] ?? ''] ?? ucfirst((string) ($l['subject_type'] ?? ''))) . ' ' . (ctype_digit($ref) ? 'n° ' . $ref : $ref))) ?></td>
                        <td data-label="Détail"><div class="g-journal-detail"><?php foreach ($detail as $k => $v): ?><span class="g-journal-tag"><em><?= e($cles[$k] ?? ucfirst(str_replace('_', ' ', (string) $k))) ?></em> <?= e($valeur($v)) ?></span><?php endforeach; ?><?php if ($l['ip']): ?><small class="g-muted">IP <?= e($l['ip']) ?></small><?php endif; ?></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
