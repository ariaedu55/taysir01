<?php
use App\Controllers\Gestion\ShowcaseEditorController;

$base = '/gestion/parametres/contenu/' . $group . '/';
$images = ['image','banner','cover','portrait','review','travelPhoto'];
$multi = ['gallery','stories'];
$large = ['intro','sections','gallery','stories','partners','schoolSelection','description','lead','notice','excerpt','asideLead','journeyIntro','pathsIntro','links'];
?>
<div class="showcase-editor">
    <aside class="g-card showcase-list" aria-label="Fiches à modifier">
        <a href="<?= e(url('/gestion/parametres/')) ?>">Paramètres</a>
        <h2><?= e($title) ?></h2>
        <?php if ($canAdd): ?><a class="g-btn g-btn-primary" href="<?= e(url($base . '?fiche=nouveau')) ?>">Ajouter une fiche</a><?php endif; ?>
        <ul>
            <?php foreach ($records as $key => $row): ?>
                <?php $visible = isset($row['status']) ? $row['status'] !== 'brouillon' : ($row['published'] ?? true); ?>
                <li><a href="<?= e(url($base . '?fiche=' . rawurlencode($key))) ?>"<?= $key === $selected ? ' aria-current="page"' : '' ?>>
                    <?= e($row['label'] ?? $row['title'] ?? $row['name'] ?? $key) ?>
                    <?php if (!$visible): ?><small>Brouillon</small><?php endif; ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </aside>
    <section class="g-card showcase-form">
        <h1><?= e($creating ? 'Nouvelle fiche' : ($record['label'] ?? $record['title'] ?? $record['name'] ?? $title)) ?></h1>
        <?php if ($error): ?><p role="alert" class="showcase-error"><?= e($error) ?></p><?php endif; ?>
        <?php if (!$creating && $group !== 'accueil'): ?><p><a href="<?= e(url('/' . $selected . '/')) ?>" target="_blank" rel="noopener">Ouvrir la page publique</a></p><?php endif; ?>
        <form action="<?= e(url($base)) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="record" value="<?= e($creating ? 'nouveau' : $selected) ?>">
            <?php foreach ($fields as $field => $label): ?>
                <?php
                $value = $record[$field] ?? '';
                $picture = in_array($field, $images, true) || ($field === 'intro' && $selected === 'parcours');
                if ($field === 'intro' && !$picture) {
                    $value = ShowcaseEditorController::plain((string) $value);
                } elseif ($field === 'sections') {
                    $value = implode("\n---\n", array_map(static fn (array $s): string => $s['title'] . "\n" . ShowcaseEditorController::plain($s['html']), $value ?: []));
                } elseif (in_array($field, ['partners', 'links'], true)) {
                    $value = implode("\n", array_map(static fn (array $p): string => implode(' | ', $p), $value ?: []));
                } elseif (is_array($value)) {
                    $value = implode("\n", $value);
                } elseif ($field === 'published_at') {
                    $value = $value ? substr($value, 0, 10) : date('Y-m-d');
                }
                ?>
                <div class="showcase-field">
                    <label for="showcase-<?= e($field) ?>"><?= e($label) ?></label>
                    <?php if ($picture): ?>
                        <?php if ($value): ?>
                            <img class="showcase-thumb" src="<?= e(media_url($value)) ?>" alt="" loading="lazy">
                            <label class="showcase-inline"><input type="checkbox" name="remove[<?= e($field) ?>]" value="1"> Retirer cette image</label>
                        <?php else: ?><small>Un visuel d’origine peut être affiché sur la page.</small><?php endif; ?>
                        <input type="hidden" name="fields[<?= e($field) ?>]" value="<?= e($value) ?>">
                        <input id="showcase-<?= e($field) ?>" type="file" name="media[<?= e($field) ?>]" accept="image/jpeg,image/png,image/webp">
                    <?php elseif (in_array($field, $large, true)): ?>
                        <textarea id="showcase-<?= e($field) ?>" name="fields[<?= e($field) ?>]" rows="<?= in_array($field, ['sections','partners'], true) ? 8 : 3 ?>"><?= e($value) ?></textarea>
                        <?php if ($field === 'sections'): ?><small>Écrivez un titre sur la première ligne, puis le texte. Séparez les rubriques par une ligne contenant trois tirets (---).</small><?php endif; ?>
                        <?php if ($field === 'links'): ?><small>Une ligne par lien, au format Titre | Description | Adresse.</small><?php endif; ?>
                        <?php if (in_array($field, $multi, true)): ?>
                            <small>Une référence par ligne. Réorganisez ou retirez des lignes pour modifier la galerie.</small>
                            <?php foreach (explode("\n", $value) as $path): ?>
                                <?php if ($path): ?><img class="showcase-thumb" src="<?= e(media_url($path)) ?>" alt="" loading="lazy"><?php endif; ?>
                            <?php endforeach; ?>
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <label>Ajouter une photo <input type="file" name="media[<?= e($field) ?>-<?= $i ?>]" accept="image/jpeg,image/png,image/webp"></label>
                            <?php endfor; ?>
                        <?php endif; ?>
                        <?php if ($field === 'partners'): ?>
                            <small>Une ligne par partenaire, au format Nom | référence. Retirez une ligne pour masquer un logo.</small>
                            <?php for ($i = 0; $i < 3; $i++): ?>
                                <div class="showcase-inline"><input name="partner[<?= $i ?>]" aria-label="Nom du partenaire <?= $i + 1 ?>" placeholder="Nom du partenaire">
                                <input type="file" name="media[partner-<?= $i ?>]" aria-label="Logo du partenaire <?= $i + 1 ?>" accept="image/jpeg,image/png,image/webp"></div>
                            <?php endfor; ?>
                        <?php endif; ?>
                        <?php if ($field === 'schoolSelection'): ?>
                            <small>Une adresse de fiche par ligne, dans l’ordre voulu. Seules les écoles publiées apparaissent.</small>
                            <details><summary>Voir les fiches disponibles</summary>
                                <ul><?php foreach ($schools as $slug => $school): ?><li><?= e($school['title']) ?> · <code><?= e($slug) ?></code></li><?php endforeach; ?></ul>
                            </details>
                        <?php endif; ?>
                    <?php else: ?>
                        <input id="showcase-<?= e($field) ?>" name="fields[<?= e($field) ?>]" type="<?= $field === 'published_at' ? 'date' : 'text' ?>" value="<?= e($value) ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if ($canAdd): ?>
                <label class="showcase-inline"><input type="checkbox" name="published" value="1"<?= !$creating && ((isset($record['status']) && $record['status'] !== 'brouillon') || (!isset($record['status']) && ($record['published'] ?? true))) ? ' checked' : '' ?>> Publier sur la vitrine</label>
                <p>Décochez la publication pour retirer la fiche de la vitrine. Le brouillon reste accessible ici.</p>
            <?php endif; ?>
            <button class="g-btn g-btn-primary" type="submit">Enregistrer</button>
        </form>
    </section>
</div>
