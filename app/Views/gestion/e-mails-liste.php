<?php
/**
 * Lignes des e-mails envoyés (4 colonnes), docs/plan-refonte-affichage.md, étape 6 : la ligne ouvre une modale avec
 * l'objet, l'erreur éventuelle et le bouton « Renvoyer ».
 *
 * @var list<array> $lignes
 * @var int $total, $pageCourante, $pages
 */
use App\Models\MailOutbox;

$kinds = [
    'welcome' => 'Bienvenue', 'request-created' => 'Demande reçue', 'request-agency' => 'Alerte demande',
    'request-updated' => 'Suivi de demande', 'reply-agency' => 'Réponse client', 'appointment-created' => 'Rendez-vous reçu',
    'appointment-agency' => 'Alerte rendez-vous', 'appointment-confirmed' => 'Rendez-vous confirmé',
    'appointment-reminder' => 'Rappel de rendez-vous', 'appointment-moved' => 'Rendez-vous déplacé',
    'appointment-cancelled' => 'Rendez-vous annulé', 'password-reset' => 'Mot de passe oublié', 'password-changed' => 'Mot de passe modifié',
    'staff-invitation' => 'Invitation équipe', 'client-invitation' => 'Invitation client', 'request-assigned' => 'Dossier affecté', 'contact-ack' => 'Contact reçu', 'contact-agency' => 'Alerte contact',
    'note-shared' => 'Compte rendu partagé', 'request-deadline-reminder' => 'Rappel d’échéance', 'resume-quotidien' => 'Résumé quotidien', 'essai' => 'E-mail d’essai',
    'rappel-piece-a-deposer' => 'Rappel : pièce à déposer', 'rappel-piece-a-corriger' => 'Rappel : pièce à corriger', 'rappel-piece-expire' => 'Rappel : pièce à renouveler',
    'rappel-attente-client' => 'Rappel : réponse attendue', 'rappel-echeance-paiement' => 'Rappel : échéance de paiement', 'rappel-paiement-retard' => 'Rappel : paiement en retard',
];
$libelleType = static fn (string $k): string => $kinds[$k] ?? ucfirst(str_replace('-', ' ', $k));
$reference = static fn (?string $r): string => $r !== null && preg_match('/\b(TAY|RDV)-[0-9A-Z-]+/', $r, $m) ? $m[0] : '';
?>
<?php if ($lignes === []): ?>
    <p class="g-table-vide">Aucun e-mail pour cette recherche.</p>
<?php else: ?>
    <table class="g-table g-table-4">
        <thead><tr><th>Date</th><th>Type</th><th>Destinataire</th><th>Statut</th></tr></thead>
        <tbody>
            <?php foreach ($lignes as $mail): $id = (int) $mail['id']; ?>
                <tr data-modal="mail-<?= $id ?>" tabindex="0">
                    <td data-label="Date" class="g-nowrap"><?= e(g_date($mail['created_at'], true)) ?></td>
                    <td class="g-cell-main"><strong><?= e($libelleType((string) $mail['kind'])) ?></strong><?php if ($reference($mail['related']) !== ''): ?><span><?= e($reference($mail['related'])) ?></span><?php endif; ?></td>
                    <td data-label="À"><?= e($mail['recipient']) ?></td>
                    <td data-label="Statut"><?= g_badge(MailOutbox::STATUSES[$mail['status']][0], MailOutbox::STATUSES[$mail['status']][1]) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($lignes as $mail): $id = (int) $mail['id']; ?>
        <?php partial('g-modal-debut', ['id' => 'mail-' . $id, 'titre' => $libelleType((string) $mail['kind']), 'icone' => 'send']); ?>
        <dl class="g-detail-infos">
            <div><dt>Date</dt><dd><?= e(g_date($mail['created_at'], true)) ?></dd></div>
            <div><dt>Destinataire</dt><dd><?= e($mail['recipient']) ?></dd></div>
            <div><dt>Statut</dt><dd><?= e(MailOutbox::STATUSES[$mail['status']][0]) ?> · <?= (int) $mail['attempts'] ?> essai<?= $mail['attempts'] > 1 ? 's' : '' ?></dd></div>
            <?php if ($mail['sent_at']): ?><div><dt>Envoyé le</dt><dd><?= e(g_date($mail['sent_at'], true)) ?></dd></div><?php endif; ?>
            <?php if ($reference($mail['related']) !== ''): ?><div><dt>Dossier ou rendez-vous</dt><dd><?= e($reference($mail['related'])) ?></dd></div><?php endif; ?>
            <div class="g-wide"><dt>Objet</dt><dd><?= e($mail['subject']) ?></dd></div>
            <?php if ($mail['last_error'] && $mail['status'] !== 'envoye'): ?><div class="g-wide"><dt>Dernière erreur</dt><dd><?= e($mail['last_error']) ?></dd></div><?php endif; ?>
        </dl>
        <div class="g-modal-actions">
            <button class="g-btn" type="button" data-modal-fermer>Fermer</button>
            <?php if ($mail['status'] !== 'envoye'): ?>
                <form method="post" action="<?= e(url('/gestion/e-mails/' . $id . '/')) ?>"><?= csrf_field() ?><button class="g-btn g-btn-primary" type="submit"><?= gestion_icone('send', 15) ?> Renvoyer</button></form>
            <?php endif; ?>
        </div>
        <?php partial('g-modal-fin'); ?>
    <?php endforeach; ?>
<?php endif; ?>
<?php partial('liste-pagination', ['page' => $pageCourante, 'pages' => $pages, 'total' => $total, 'unite' => 'e-mail']); ?>
