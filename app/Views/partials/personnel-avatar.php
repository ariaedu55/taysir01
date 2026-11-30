<?php
/**
 * Photo d'un membre du personnel (servie depuis le dossier privé) ou ses initiales.
 *
 * @var array  $membre
 * @var string $taille  'sm' ou ''
 */
$initiales = mb_strtoupper(mb_substr((string) $membre['first_name'], 0, 1) . mb_substr((string) $membre['last_name'], 0, 1));
$familles = ['admin' => 'jour', 'secretaire' => 'rdv', 'prospection' => 'pro', 'commerciale' => 'pro', 'conseiller' => 'rdv', 'orientation' => 'ori', 'traitement' => 'ech', 'comptable' => 'fin'];
?>
<?php if (!empty($membre['photo'])): ?>
    <img class="g-avatar g-avatar-photo<?= ($taille ?? '') === 'sm' ? ' is-sm' : '' ?>" src="<?= e(url('/gestion/equipe/' . (int) $membre['id'] . '/photo/')) ?>" alt="" width="40" height="40" loading="lazy">
<?php else: ?>
    <span class="g-avatar<?= ($taille ?? '') === 'sm' ? ' is-sm' : '' ?> is-num is-<?= e($familles[$membre['role']] ?? 'neutre') ?>" aria-hidden="true"><?= e($initiales) ?></span>
<?php endif; ?>
