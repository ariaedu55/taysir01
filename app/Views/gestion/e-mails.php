<?php
/**
 * E-mails envoyés par le portail (/gestion/e-mails/, administrateur), docs/notifications-email.md.
 *
 * @var list<array>        $mails
 * @var array<string, int> $counts
 * @var string|null        $status
 * @var string             $driver
 */
use App\Models\MailOutbox;

$kinds = [
    'welcome' => 'Bienvenue', 'request-created' => 'Demande reçue', 'request-agency' => 'Alerte demande',
    'request-updated' => 'Suivi de demande', 'reply-agency' => 'Réponse client', 'appointment-created' => 'Rendez-vous reçu',
    'appointment-agency' => 'Alerte rendez-vous', 'appointment-confirmed' => 'Rendez-vous confirmé',
    'appointment-reminder' => 'Rappel de rendez-vous', 'appointment-moved' => 'Rendez-vous déplacé',
    'appointment-cancelled' => 'Rendez-vous annulé', 'password-reset' => 'Mot de passe oublié', 'password-changed' => 'Mot de passe modifié',
    'staff-invitation' => 'Invitation équipe', 'request-assigned' => 'Dossier affecté', 'contact-ack' => 'Contact reçu', 'contact-agency' => 'Alerte contact',
    'note-shared' => 'Compte rendu partagé', 'request-deadline-reminder' => 'Rappel d’échéance', 'resume-quotidien' => 'Résumé quotidien', 'essai' => 'E-mail d’essai',
    'rappel-piece-a-deposer' => 'Rappel : pièce à déposer', 'rappel-piece-a-corriger' => 'Rappel : pièce à corriger', 'rappel-piece-expire' => 'Rappel : pièce à renouveler',
    'rappel-attente-client' => 'Rappel : réponse attendue', 'rappel-echeance-paiement' => 'Rappel : échéance de paiement', 'rappel-paiement-retard' => 'Rappel : paiement en retard',
];
// Libellé lisible pour un type inconnu ; la clé technique de regroupement (« resume:2:… ») n'est pas affichée, seule une référence de dossier l'est
$libelleType = static fn (string $k): string => $kinds[$k] ?? ucfirst(str_replace('-', ' ', $k));
$reference = static fn (?string $r): string => $r !== null && preg_match('/\b(TAY|RDV)-[0-9A-Z-]+/', $r, $m) ? $m[0] : '';
?>
<?php if ($driver === 'log'): ?>
    <p class="g-flash is-ech" role="note"><?= gestion_icone('alert', 17) ?> Envoi réel désactivé : les e-mails ne partent pas, ils sont écrits dans le journal. <a href="<?= e(url('/gestion/reglages-e-mail/')) ?>">Configurer l’envoi (SMTP)</a></p>
<?php endif; ?>
<div class="g-toolbar">
    <div class="g-views" role="group" aria-label="Filtrer par statut">
        <a class="g-view-link" href="<?= e(url('/gestion/e-mails/')) ?>"<?= $status === null ? ' aria-current="true"' : '' ?>>Tous<span><?= (int) array_sum($counts) ?></span></a>
        <?php foreach (MailOutbox::STATUSES as $cle => [$label]): ?>
            <a class="g-view-link" href="<?= e(url('/gestion/e-mails/?statut=' . $cle)) ?>"<?= $status === $cle ? ' aria-current="true"' : '' ?>><?= e($label) ?><span><?= (int) ($counts[$cle] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="g-table-wrap">
    <?php if ($mails === []): ?>
        <p class="g-empty">Aucun e-mail pour ce filtre.</p>
    <?php else: ?>
        <table class="g-table">
            <thead><tr><th>Date</th><th>Type</th><th>Destinataire</th><th>Objet</th><th>Statut</th><th><span class="sr-only">Action</span></th></tr></thead>
            <tbody>
                <?php foreach ($mails as $mail): ?>
                    <tr>
                        <td><?= e(g_date($mail['created_at'], true)) ?></td>
                        <td class="g-cell-main"><strong><?= e($libelleType((string) $mail['kind'])) ?></strong><?php if ($reference($mail['related']) !== ''): ?><span><?= e($reference($mail['related'])) ?></span><?php endif; ?></td>
                        <td data-label="À"><?= e($mail['recipient']) ?></td>
                        <td data-label="Objet"><?= e($mail['subject']) ?><?php if ($mail['last_error'] && $mail['status'] !== 'envoye'): ?><br><small class="g-muted"><?= e($mail['last_error']) ?> (<?= (int) $mail['attempts'] ?> essai<?= $mail['attempts'] > 1 ? 's' : '' ?>)</small><?php endif; ?></td>
                        <td><?= g_badge(MailOutbox::STATUSES[$mail['status']][0], MailOutbox::STATUSES[$mail['status']][1]) ?></td>
                        <td>
                            <?php if ($mail['status'] !== 'envoye'): ?>
                                <form method="post" action="<?= e(url('/gestion/e-mails/' . $mail['id'] . '/')) ?>"><?= csrf_field() ?><button class="g-btn g-btn-sm" type="submit">Renvoyer</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
