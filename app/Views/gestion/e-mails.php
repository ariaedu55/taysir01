<?php
/**
 * E-mails envoyés par le portail (/gestion/e-mails/, administrateur), docs/notifications-email.md.
 * docs/plan-refonte-affichage.md, étape 6 : recherche en temps réel, filtre par statut, 4 colonnes, pagination AJAX,
 * détail et « Renvoyer » en modale.
 *
 * @var list<array>        $lignes
 * @var int                $total, $pageCourante, $pages
 * @var string             $q
 * @var array<string, int> $counts
 * @var string|null        $status
 * @var string             $driver
 */
use App\Models\MailOutbox;

?>
<?php if ($driver === 'log'): ?>
    <p class="g-flash is-ech" role="note"><?= gestion_icone('alert', 17) ?> Envoi réel désactivé : les e-mails ne partent pas, ils sont écrits dans le journal. <a href="<?= e(url('/gestion/reglages-e-mail/')) ?>">Configurer l’envoi (SMTP)</a></p>
<?php endif; ?>
<div data-liste="<?= e(url('/gestion/e-mails/')) ?>">
<section class="g-kpis" aria-label="E-mails par statut">
    <?php foreach (MailOutbox::STATUSES as $cle => [$label, $ton]): ?>
        <button class="g-kpi is-<?= e(['green' => 'ok', 'amber' => 'ech', 'red' => 'urgent'][$ton] ?? 'neutre') ?><?= $status === $cle ? ' is-actif' : '' ?>" type="button" data-liste-poser="statut=<?= e($cle) ?>"><span class="g-kpi-icon"><?= gestion_icone('send') ?></span><strong><?= (int) ($counts[$cle] ?? 0) ?></strong><span class="g-kpi-label"><?= e($label) ?></span></button>
    <?php endforeach; ?>
</section>

<section aria-labelledby="liste-mails">
    <div class="g-section-titre"><h2 id="liste-mails"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('send', 18) ?></span>E-mails envoyés</h2></div>
    <form class="g-liste-filtres" data-liste-filtres role="search">
        <input type="hidden" name="liste" value="1">
        <label class="g-liste-recherche"><span class="sr-only">Rechercher un e-mail</span><?= gestion_icone('search', 16) ?><input class="g-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Destinataire, objet ou référence" autocomplete="off"></label>
        <label><span class="sr-only">Statut</span><select class="g-select" name="statut"><option value="">Tous les statuts (<?= (int) array_sum($counts) ?>)</option><?php foreach (MailOutbox::STATUSES as $cle => [$label]): ?><option value="<?= e($cle) ?>"<?= $status === $cle ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    </form>
    <div class="g-table-wrap" data-liste-corps>
        <?php require __DIR__ . '/e-mails-liste.php'; ?>
    </div>
</section>
</div>
