<?php

use App\Models\Appointment;

require_once BASE_PATH . '/app/Views/gestion/icones.php';

$errors = errors();
$path = '/rendez_vous_orientation/';
$return = $path . ($motive !== '' ? '?motif=' . rawurlencode($motive) : '') . '#formulaire';
$offices = array_filter(config('site.offices'), static fn (array $office) => $office['phone'] !== null);
$topics = [
    'orientation-filieres' => ['compass', 'Choisir une filière', 'mint'],
    'orientation-metiers' => ['target', 'Choisir un métier', 'violet'],
    'admission' => ['building', 'Admission', 'blue'],
    'visa' => ['file', 'Visa', 'violet'],
    'logement' => ['home', 'Logement', 'mint'],
    'prise-en-charge' => ['wallet', 'Prise en charge', 'amber'],
    'voyage' => ['plane', 'Billet d’avion ou hôtel', 'blue'],
    'renseignement' => ['chat', 'Autre question', 'amber'],
];
$modes = [
    'agence-dakar' => ['building', 'Agence de Dakar', 'blue'],
    'agence-ziguinchor' => ['building', 'Agence de Ziguinchor', 'violet'],
    'telephone' => ['phone', 'Téléphone', 'amber'],
    'whatsapp' => ['chat', 'WhatsApp', 'mint'],
    'visio' => ['video', 'Visio', 'violet'],
];
$periods = [
    'matin' => ['sun', Appointment::SLOTS['matin'], 'amber'],
    'apres-midi' => ['clock', Appointment::SLOTS['apres-midi'], 'violet'],
];
$steps = ['Votre projet', 'Mode et date', 'Coordonnées'];
$choices = static function (string $name, string $legend, array $options, string $selected = '') use ($errors): void {
    $error = $errors[$name] ?? null;
    $current = old($name, $selected);
    $errorId = 'champ-' . $name . '-erreur';
    ?>
    <fieldset class="field appointment-choice-group<?= $error ? ' has-error' : '' ?>"<?= $error ? ' aria-describedby="' . e($errorId) . '"' : '' ?>>
        <legend><?= e($legend) ?></legend>
        <div class="appointment-options">
            <?php foreach ($options as $value => [$icon, $label, $tone]): ?>
                <label class="appointment-option appointment-tone-<?= e($tone) ?>">
                    <input type="radio" name="<?= e($name) ?>" value="<?= e($value) ?>" required<?= $current === $value ? ' checked' : '' ?><?= $error ? ' aria-invalid="true" aria-describedby="' . e($errorId) . '"' : '' ?>>
                    <span class="appointment-option-body">
                        <span class="appointment-option-icon"><?= gestion_icone($icon, 19) ?></span>
                        <span><?= e($label) ?></span>
                        <span class="appointment-radio"><?= gestion_icone('check', 13) ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($error): ?><p class="field-error" id="<?= e($errorId) ?>"><?= e($error) ?></p><?php endif; ?>
    </fieldset>
    <?php
};
?>
<main id="contenu" class="appointment-page">
    <div class="wrap appointment-wrap">
        <nav class="breadcrumb" aria-label="Fil d’Ariane">
            <ol>
                <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
                <li aria-current="page">Rendez-vous</li>
            </ol>
        </nav>
        <header class="appointment-hero">
            <div class="appointment-intro">
                <h1>Parlons de<br> <em>votre projet.</em></h1>
                <p>Prenez rendez-vous avec un conseiller Taysir pour préparer vos études ou votre voyage. En agence ou à distance, choisissez ce qui vous convient.</p>
                <p class="appointment-guest"><?= gestion_icone($user === null ? 'users' : 'check', 19) ?> <?= $user === null ? 'Accessible sans compte' : 'Retrouvez vos rendez-vous dans votre espace' ?></p>
            </div>
            <img src="<?= e(asset('images/journey/orientation.webp')) ?>" width="1080" height="540" alt="" fetchpriority="high">
        </header>

        <div class="appointment-layout" id="formulaire">
            <div class="appointment-booking">
                <?php partial('flash'); ?>
                <form class="portal-form appointment-booking-form" method="post" action="<?= e(url($path)) ?>" data-appointment-form>
                    <?= csrf_field() ?>
                    <div class="form-trap" aria-hidden="true">
                        <label for="champ-site-web">Ne pas remplir</label>
                        <input id="champ-site-web" name="site_web" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <ol class="appointment-progress" data-appointment-progress aria-label="Étapes du rendez-vous" hidden>
                        <?php foreach ($steps as $index => $label): ?>
                            <li><button type="button" data-appointment-go="<?= $index ?>" aria-controls="rendez-vous-etape-<?= $index ?>" disabled>
                                <span class="appointment-step-number" aria-hidden="true"><span><?= $index + 1 ?></span><?= gestion_icone('check', 15) ?></span>
                                <span><?= e($label) ?></span>
                            </button></li>
                        <?php endforeach; ?>
                    </ol>

                    <section class="appointment-panel" data-appointment-step id="rendez-vous-etape-0" aria-labelledby="rendez-vous-projet">
                        <h2 id="rendez-vous-projet" tabindex="-1">De quoi souhaitez-vous parler ?</h2>
                        <p class="appointment-panel-lead">Choisissez le sujet principal pour que le conseiller puisse préparer l’échange.</p>
                        <?php $choices('motive', 'Objet du rendez-vous', $topics, $motive); ?>
                    </section>

                    <section class="appointment-panel" data-appointment-step id="rendez-vous-etape-1" aria-labelledby="rendez-vous-moment">
                        <h2 id="rendez-vous-moment" tabindex="-1">Quand et comment se rencontrer ?</h2>
                        <p class="appointment-panel-lead"><?= $direct ? 'Choisissez un créneau disponible ou indiquez le moment qui vous arrange.' : 'Indiquez vos préférences. L’agence vous recontacte pour confirmer l’heure exacte.' ?></p>
                        <?php $choices('mode', 'Mode de rendez-vous', $modes); ?>
                        <div class="appointment-schedule">
                            <?php partial('form-field', ['name' => 'preferred_date', 'label' => 'Jour souhaité', 'type' => 'date', 'required' => true, 'min' => $minDate, 'max' => $maxDate, 'hint' => 'Du lundi au samedi. Le samedi, choisissez le matin.']); ?>
                            <?php if ($direct): ?>
                                <div class="field appointment-direct<?= isset($errors['direct_time']) ? ' has-error' : '' ?>" data-direct-slots="<?= e(url($path . 'creneaux/')) ?>">
                                    <input type="hidden" name="booking_token" value="<?= e($bookingToken) ?>">
                                    <div data-direct-picker hidden>
                                        <label for="direct-time">Heure disponible (heure de l’agence)</label>
                                        <div class="field-control field-select">
                                            <select id="direct-time" name="direct_time" data-previous-time="<?= e(old('direct_time')) ?>"><option value="">Demander un horaire à l’agence</option></select>
                                        </div>
                                    </div>
                                    <p data-slot-status role="status"></p>
                                    <?php if (isset($errors['direct_time'])): ?><p class="field-error" role="alert"><?= e($errors['direct_time']) ?></p><?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <div data-appointment-periods>
                                <?php $choices('preferred_slot', 'Moment de la journée', $periods); ?>
                            </div>
                        </div>
                    </section>

                    <section class="appointment-panel" data-appointment-step id="rendez-vous-etape-2" aria-labelledby="rendez-vous-coordonnees">
                        <h2 id="rendez-vous-coordonnees" tabindex="-1">Vos coordonnées</h2>
                        <p class="appointment-panel-lead">L’agence utilise ces coordonnées pour vous répondre au sujet du rendez-vous.</p>
                        <div class="field-grid">
                            <?php partial('form-field', ['name' => 'first_name', 'label' => 'Prénom', 'required' => true, 'autocomplete' => 'given-name', 'value' => $user['first_name'] ?? '']); ?>
                            <?php partial('form-field', ['name' => 'last_name', 'label' => 'Nom', 'required' => true, 'autocomplete' => 'family-name', 'value' => $user['last_name'] ?? '']); ?>
                            <?php partial('form-field', ['name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'value' => $user['email'] ?? '']); ?>
                            <?php partial('form-field', ['name' => 'phone', 'label' => 'Téléphone (WhatsApp)', 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => '+221 77 000 00 00', 'value' => (string) ($user['phone'] ?? '')]); ?>
                            <?php partial('form-field', ['name' => 'message', 'label' => 'Précisions sur votre projet', 'type' => 'textarea', 'hint' => 'Indiquez les questions que vous souhaitez aborder avec votre conseiller.']); ?>
                        </div>
                        <div class="appointment-recap" data-appointment-recap hidden>
                            <h3><?= gestion_icone('calendar', 19) ?> Votre demande en bref</h3>
                            <dl>
                                <div><dt>Sujet</dt><dd data-recap-motive></dd></div>
                                <div><dt>Mode</dt><dd data-recap-mode></dd></div>
                                <div><dt>Quand</dt><dd data-recap-date></dd></div>
                            </dl>
                        </div>
                    </section>

                    <div class="appointment-actions">
                        <button class="button appointment-back" type="button" data-appointment-back hidden><?= gestion_icone('collapse', 17) ?> Retour</button>
                        <button class="button appointment-next" type="button" data-appointment-next hidden>Continuer <?= gestion_icone('arrow', 17) ?></button>
                        <button class="button appointment-submit" type="submit" data-appointment-submit><span>Envoyer ma demande</span><?= gestion_icone('arrow', 17) ?></button>
                    </div>
                </form>
            </div>

            <aside class="appointment-aside" aria-label="Contacter Taysir">
                <section class="appointment-help">
                    <div class="appointment-help-icon"><?= gestion_icone('chat', 22) ?></div>
                    <h2>Besoin d’aide ?</h2>
                    <p>Une question sur votre rendez-vous ? Échangez avec l’équipe Taysir.</p>
                    <a class="button appointment-whatsapp" href="<?= e(config('site.contact.whatsapp')) ?>"><?= gestion_icone('chat', 17) ?> Écrire sur WhatsApp</a>
                </section>
                <details class="appointment-offices">
                    <summary><?= gestion_icone('clock', 19) ?> Horaires et agences <?= gestion_icone('chevron-down', 16) ?></summary>
                    <?php partial('opening-hours'); ?>
                    <ul class="office-list">
                        <?php foreach ($offices as $office): ?>
                            <li><strong><?= e($office['city']) ?></strong><span><?= e($office['label']) ?></span>
                                <a href="tel:<?= e(str_replace(' ', '', $office['phone'])) ?>"><?= e($office['phone']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <?php if ($user === null): ?>
                    <p class="appointment-account">Vous avez déjà un compte ? <a href="<?= e(url('/connexion/?retour=' . rawurlencode($return))) ?>">Connectez-vous</a> pour suivre vos rendez-vous.</p>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</main>
