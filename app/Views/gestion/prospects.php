<?php
/**
 * Prospects (/gestion/prospects/), docs/plan-refonte-gestion-3.md, étape 15 : mini-cartes et boutons en haut, puis
 * l'explorateur en cascade campagne → établissement → niveau → prospect → fiche (panneaux plein écran, recherche
 * en temps réel et pages chargées en AJAX).
 *
 * @var array $stats
 * @var bool $manage
 * @var list<array> $schools, $campaigns
 * @var array $me
 */
use App\Models\Prospect;
use App\Services\ProspectionExplorateur;

$root = '/gestion/prospects/';
$vue = (string) ($_GET['vue'] ?? '');
$indicators = [
    ['Prospects', $stats['total'], 'rdv', 'users', ''],
    $me['role'] === 'commerciale' ? ['Relances à faire', $stats['relances'], 'ech', 'clock', 'relances'] : ['Non attribués', $stats['libres'], 'ech', 'queue', 'libres'],
    ['À rappeler', (int) ($stats['a_rappeler'] ?? 0), 'pro', 'phone', 'a-rappeler'],
    ['Intéressés', (int) ($stats['interesses'] ?? 0), 'ori', 'target', 'interesse'],
    ['Transmis à l’accueil', $stats['transmis'], 'ok', 'check', 'transmis'],
];
$libellesVues = ['libres' => 'Non attribués', 'relances' => 'Relances à faire', 'a-rappeler' => 'À rappeler', 'interesse' => 'Intéressés', 'transmis' => 'Transmis à l’accueil'];
$config = ['racine' => 'campagnes', 'contexte' => [], 'niveaux' => ProspectionExplorateur::niveaux($me, 'prospects')];
if (isset($libellesVues[$vue])) {
    $config['ouvrirNiveau'] = ['cle' => 'prospects', 'contexte' => ['vue' => $vue], 'chemin' => [$libellesVues[$vue]]];
}
if (ctype_digit((string) ($_GET['fiche'] ?? ''))) {
    $config['ouvrirFiche'] = ['url' => url($root . (int) $_GET['fiche'] . '/') . '?fragment=1', 'chemin' => ['Fiche du prospect']];
}
?>
<div class="g-actions-page g-prospect-actions">
    <?php if ($schools && $campaigns): ?><button class="g-btn g-btn-primary" type="button" data-modal="modale-prospect"><?= gestion_icone('plus', 16) ?> Ajouter un prospect</button><?php endif; ?>
    <?php if ($manage): ?><a class="g-btn" href="<?= e(url($root . 'importer/')) ?>"><?= gestion_icone('upload', 16) ?> Importer</a><?php endif; ?>
</div>
<?php if ($error = errors()['prospection'] ?? null): ?><p class="g-field-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php $ajoutOuvert = old('first_name') !== ''; $erreurAjout = $ajoutOuvert ? (errors()['prospection'] ?? null) : null; ?>

<section class="g-kpis" aria-label="Indicateurs de prospection">
    <?php foreach ($indicators as [$label, $value, $tone, $icon, $cle]): ?>
        <a class="g-kpi is-<?= e($tone) ?>" href="<?= e(g_filtre($root, ['vue' => $cle ?: null])) ?>"<?= $vue === $cle && $cle !== '' ? ' aria-current="true"' : '' ?>>
            <span class="g-kpi-icon"><?= gestion_icone($icon) ?></span><strong><?= (int) $value ?></strong><span class="g-kpi-label"><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</section>

<section aria-labelledby="titre-campagnes">
    <div class="g-section-titre"><h2 id="titre-campagnes"><span class="g-head-icon" aria-hidden="true"><?= gestion_icone('flag', 18) ?></span>Campagnes de prospection</h2></div>
    <p class="g-muted g-explorateur-aide">Choisissez une campagne, puis l’établissement, puis le niveau, pour arriver aux prospects et à leur fiche.</p>
    <?php partial('explorateur', ['config' => $config]); ?>
</section>

<?php if ($schools && $campaigns): ?>
    <?php partial('g-modal-debut', ['id' => 'modale-prospect', 'titre' => 'Ajouter un prospect', 'icone' => 'target', 'taille' => 'large',
        'intro' => 'Élève rencontré lors d’une campagne : il est rattaché à son établissement et à la campagne.', 'ouvert' => $ajoutOuvert]); ?>
        <form method="post" action="<?= e(url($root)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php if ($erreurAjout): ?><p class="g-field-error" role="alert"><?= e($erreurAjout) ?></p><?php endif; ?>
            <div class="g-form-2col g-prospect-fields">
                <label class="g-form-row">Prénom <input class="g-input" name="first_name" maxlength="80" required value="<?= e(old('first_name')) ?>"></label>
                <label class="g-form-row">Nom <input class="g-input" name="last_name" maxlength="80" required value="<?= e(old('last_name')) ?>"></label>
                <label class="g-form-row">Téléphone de l’élève <input class="g-input" name="phone" type="tel" maxlength="30" data-telephone value="<?= e(old('phone')) ?>"></label>
                <label class="g-form-row">E-mail de l’élève <input class="g-input" name="email" type="email" maxlength="190" value="<?= e(old('email')) ?>"></label>
                <label class="g-form-row">Nom du parent <input class="g-input" name="parent_name" maxlength="120" value="<?= e(old('parent_name')) ?>" placeholder="Mme Ndiaye"></label>
                <label class="g-form-row">Téléphone du parent <input class="g-input" name="parent_phone" type="tel" maxlength="30" data-telephone value="<?= e(old('parent_phone')) ?>"></label>
                <?php partial('prospect-context', ['schools' => $schools, 'campaigns' => $campaigns]); ?>
                <label class="g-form-row g-wide">Niveau
                    <select class="g-select" name="level" required>
                        <option value="">Choisir le niveau</option>
                        <?php foreach (Prospect::NIVEAUX as $cycle => $niveaux): ?>
                            <optgroup label="<?= e($cycle) ?>"><?php foreach ($niveaux as $niveau): ?><option value="<?= e($niveau) ?>"<?= old('level') === $niveau ? ' selected' : '' ?>><?= e($niveau) ?></option><?php endforeach; ?></optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <p class="g-muted">Renseignez au moins un téléphone (élève ou parent) ou l’e-mail ; les numéros gardent l’indicatif du pays. L’établissement manque ? <a href="<?= e(url('/gestion/prospects/etablissements/')) ?>">Ajoutez-le d’abord</a>.</p>
            <div class="g-modal-actions">
                <button class="g-btn" type="button" data-modal-fermer>Annuler</button>
                <button class="g-btn g-btn-success" type="submit"><?= gestion_icone('check', 15) ?> Enregistrer le prospect</button>
            </div>
        </form>
    <?php partial('g-modal-fin'); ?>
<?php endif; ?>
