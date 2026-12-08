<?php $id = (int) ($member['id'] ?? 0); ?>
<div class="vitrine-editor-grid">
    <section class="g-card" aria-labelledby="vitrine-list-title">
        <div class="g-card-head"><h2 id="vitrine-list-title">Profils de la vitrine</h2></div>
        <a class="g-btn" href="<?= e(url('/gestion/parametres/equipe-vitrine/')) ?>">Ajouter un membre</a>
        <?php if (!$members): ?><p class="g-muted">Aucun profil enregistré.</p><?php endif; ?>
        <ul class="vitrine-member-list">
            <?php foreach ($members as $row): ?>
                <li>
                    <a href="<?= e(url('/gestion/parametres/equipe-vitrine/?membre=' . $row['id'])) ?>"<?= (int) $row['id'] === $id ? ' aria-current="page"' : '' ?>>
                        <strong><?= e($row['name']) ?></strong>
                        <span><?= e($row['role_label']) ?> · <?= $row['published'] ? 'Publié' : 'Brouillon' ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="g-card g-form-card" aria-labelledby="vitrine-editor-title">
        <div class="g-card-head"><h1 id="vitrine-editor-title"><?= $id ? 'Modifier le profil' : 'Ajouter un profil' ?></h1></div>
        <p class="g-muted">Les profils publiés apparaissent sur la page Équipe. L’accueil présente les deux premiers selon l’ordre d’affichage.</p>
        <?php if ($error): ?><p class="g-vitrine-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form class="vitrine-member-form" action="<?= e(url('/gestion/parametres/equipe-vitrine/')) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <label>Nom complet <input name="name" maxlength="120" required value="<?= e($member['name'] ?? '') ?>"></label>
            <label>Rôle affiché <input name="role_label" maxlength="140" required value="<?= e($member['role_label'] ?? '') ?>"></label>
            <label>Description <textarea name="description" rows="4" maxlength="1500" required><?= e($member['description'] ?? '') ?></textarea></label>
            <label>Missions <textarea name="missions" rows="4" maxlength="700" required aria-describedby="vitrine-missions-help"><?= e($member['missions'] ?? '') ?></textarea></label>
            <p id="vitrine-missions-help" class="g-muted">Une mission par ligne.</p>
            <?php if ($id && !empty($member['has_photo'])): ?>
                <img class="vitrine-photo-preview" src="<?= e(url('/gestion/parametres/equipe-vitrine/photo/' . $id . '/')) ?>" alt="Portrait actuel">
                <label><input type="checkbox" name="remove_photo" value="1"> Retirer le portrait actuel</label>
            <?php endif; ?>
            <label>Portrait <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="vitrine-photo-help"></label>
            <p class="g-muted" id="vitrine-photo-help">JPEG, PNG ou WebP · 5 Mo maximum. Privilégiez un portrait cadré au centre.</p>
            <label>Ordre d’affichage <input type="number" name="position" min="0" max="9999" required value="<?= e((string) ($member['position'] ?? 0)) ?>"></label>
            <label><input type="checkbox" name="published" value="1" <?= !empty($member['published']) ? 'checked' : '' ?>> Publier sur la vitrine</label>
            <button class="g-btn g-btn-primary" type="submit">Enregistrer le profil</button>
        </form>
    </section>
</div>
