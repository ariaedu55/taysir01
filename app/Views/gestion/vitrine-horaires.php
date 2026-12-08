<section class="g-card g-form-card vitrine-settings">
    <div class="g-card-head"><h1>Horaires de la vitrine</h1></div>
    <p class="g-muted">Ces horaires sont affichés sur l’accueil, sur les pages Contact et Rendez-vous et dans la FAQ. Les créneaux de réservation se règlent dans l’agenda.</p>
    <?php if ($error): ?><p class="g-vitrine-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <?php foreach (\App\Models\PublicShowcase::DAYS as $day => $label): ?>
            <?php [$open, $close] = $hours[$day]; ?>
            <fieldset class="vitrine-hours-row">
                <legend><?= e($label) ?></legend>
                <label><input type="checkbox" name="hours[<?= $day ?>][closed]" value="1" <?= $open === null ? 'checked' : '' ?>> Fermé</label>
                <label>Ouverture <input type="time" name="hours[<?= $day ?>][open]" value="<?= e(substr($open ?? '', 0, 5)) ?>"></label>
                <label>Fermeture <input type="time" name="hours[<?= $day ?>][close]" value="<?= e(substr($close ?? '', 0, 5)) ?>"></label>
            </fieldset>
        <?php endforeach; ?>
        <button class="g-btn g-btn-primary" type="submit">Enregistrer les horaires</button>
    </form>
</section>
