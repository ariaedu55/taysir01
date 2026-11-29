<?php
/**
 * Réglages e-mail (/gestion/reglages-e-mail/), administrateur. Le mot de passe n'est jamais réaffiché.
 *
 * @var array|null $stored  Réglages enregistrés dans la gestion
 * @var string     $driver  smtp, mail ou log (journal)
 * @var array      $smtp, $from
 * @var string     $agency
 * @var bool       $sendImmediately
 * @var array      $me
 */
use App\Services\Mail\MailSettings;

$errors = errors();
$v = static fn (string $cle, mixed $defaut = ''): string => (string) old($cle, (string) ($stored[$cle] ?? $defaut));
$actif = $driver !== 'log';
$champ = static fn (string $nom): string => isset($errors[$nom]) ? '<p class="g-field-error">' . e($errors[$nom]) . '</p>' : '';
$motDePasseEnregistre = ($stored['password'] ?? '') !== '';
?>
<div class="g-grid g-grid-2">
    <section class="g-card g-form-card is-ok" aria-labelledby="smtp-titre">
        <div class="g-card-head"><h2 id="smtp-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('send', 18) ?></span>Serveur d’envoi (SMTP)</h2></div>
        <?php if (isset($errors['reglages'])): ?><p class="g-field-error" role="alert"><?= e($errors['reglages']) ?></p><?php endif; ?>
        <form method="post" action="<?= e(url('/gestion/reglages-e-mail/')) ?>" autocomplete="off" novalidate class="g-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <label class="g-form-row g-inline-check"><input type="checkbox" name="enabled" value="1"<?= ($stored === null ? false : (bool) ($stored['enabled'] ?? false)) ? ' checked' : '' ?>> Activer l’envoi réel des e-mails</label>
            <div class="g-form-grid g-form-2">
                <label class="g-form-row">Serveur SMTP <input class="g-input" name="host" value="<?= e($v('host', $smtp['host'] ?? '')) ?>" placeholder="smtp.gmail.com" maxlength="190" spellcheck="false"></label>
                <label class="g-form-row">Port <input class="g-input" name="port" value="<?= e($v('port', (string) ($smtp['port'] ?? 587))) ?>" inputmode="numeric" maxlength="5"></label>
                <label class="g-form-row">Chiffrement
                    <select class="g-select" name="encryption">
                        <?php $chiffrement = $v('encryption', ($smtp['encryption'] ?? 'tls') ?: 'none'); ?>
                        <?php foreach (MailSettings::ENCRYPTIONS as $cle => $libelle): ?><option value="<?= e($cle) ?>"<?= $chiffrement === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label class="g-form-row">Identifiant <input class="g-input" name="username" value="<?= e($v('username', $smtp['username'] ?? '')) ?>" placeholder="contact@taysir-orientation.com" maxlength="190" autocomplete="off" spellcheck="false"></label>
                <label class="g-form-row g-form-wide">Mot de passe <span class="g-muted"><?= $motDePasseEnregistre ? '(enregistré : laissez vide pour le garder)' : '(ou mot de passe d’application)' ?></span>
                    <input class="g-input" type="password" name="password" maxlength="512" autocomplete="new-password" placeholder="<?= $motDePasseEnregistre ? '••••••••••' : '' ?>">
                </label>
                <label class="g-form-row">Adresse d’expédition <input class="g-input" name="from_address" value="<?= e($v('from_address', $from['address'] ?? '')) ?>" maxlength="190" spellcheck="false"></label>
                <label class="g-form-row">Nom affiché <input class="g-input" name="from_name" value="<?= e($v('from_name', $from['name'] ?? 'Taysir Orientation Voyage')) ?>" maxlength="120"></label>
                <label class="g-form-row">Boîte de l’agence <span class="g-muted">(reçoit les notifications internes)</span><input class="g-input" name="agency" value="<?= e($v('agency', $agency)) ?>" maxlength="190" spellcheck="false"></label>
                <label class="g-form-row">Moment de l’envoi
                    <select class="g-select" name="send_immediately">
                        <?php $immediat = old('send_immediately', ($stored['send_immediately'] ?? $sendImmediately) ? '1' : '0'); ?>
                        <option value="1"<?= $immediat === '1' ? ' selected' : '' ?>>Tout de suite (sans tâche planifiée)</option>
                        <option value="0"<?= $immediat === '0' ? ' selected' : '' ?>>Par la tâche planifiée (chaque minute)</option>
                    </select>
                </label>
            </div>
            <?= $champ('host') . $champ('port') . $champ('encryption') . $champ('from_address') . $champ('agency') . $champ('password') ?>
            <p class="g-muted g-form-note">La plupart des fournisseurs exigent que l’adresse d’expédition soit celle du compte SMTP. Pour Gmail ou Outlook, utilisez un « mot de passe d’application ».</p>
            <div><button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 16) ?> Enregistrer les réglages</button></div>
        </form>
    </section>

    <div class="g-grid">
        <section class="g-card is-rdv" aria-labelledby="etat-titre">
            <div class="g-card-head"><h2 id="etat-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('chart', 18) ?></span>État de l’envoi</h2>
                <?= g_badge($actif ? 'Envoi réel activé' : 'Journal seulement (aucun envoi)', $actif ? 'green' : 'amber') ?></div>
            <dl class="g-chiffres">
                <div><dt>Source des réglages</dt><dd><?= $stored !== null ? 'Gestion' : 'Fichiers du serveur' ?></dd></div>
                <div><dt>Serveur</dt><dd><?= e(($smtp['host'] ?? '') !== '' ? $smtp['host'] . ':' . ($smtp['port'] ?? '') : '—') ?></dd></div>
                <div><dt>Expéditeur</dt><dd><?= e((string) ($from['address'] ?? '—')) ?></dd></div>
                <div><dt>Envoi</dt><dd><?= $sendImmediately ? 'Tout de suite' : 'Tâche planifiée' ?></dd></div>
            </dl>
            <?php if (!empty($stored['updated_at'])): ?><p class="g-muted g-form-note">Modifié le <?= e(g_date((string) $stored['updated_at'], true)) ?>.</p><?php endif; ?>
            <?php if ($actif && $stored !== null): ?>
                <form method="post" action="<?= e(url('/gestion/reglages-e-mail/')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="action" value="disable">
                    <button class="g-btn g-btn-warning" type="submit">Désactiver l’envoi réel</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="g-card is-ok" aria-labelledby="essai-titre">
            <div class="g-card-head"><h2 id="essai-titre"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('check', 18) ?></span>E-mail d’essai</h2></div>
            <p>Envoie tout de suite un e-mail à <strong><?= e((string) $me['email']) ?></strong> avec les réglages enregistrés. En cas d’échec, la raison exacte s’affiche ici.</p>
            <?php if (isset($errors['essai'])): ?><p class="g-field-error" role="alert"><?= e($errors['essai']) ?></p><?php endif; ?>
            <form method="post" action="<?= e(url('/gestion/reglages-e-mail/')) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="test">
                <button class="g-btn g-btn-primary" type="submit"><?= gestion_icone('send', 16) ?> Envoyer un e-mail d’essai</button>
            </form>
        </section>
    </div>
</div>
