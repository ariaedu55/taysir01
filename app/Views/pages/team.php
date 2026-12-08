<main id="contenu" class="team-page">
    <header class="team-intro">
        <div class="wrap">
            <h1>L’équipe <em>Taysir</em></h1>
            <p>De votre premier choix d’orientation à la préparation du départ, découvrez les personnes qui vous accompagnent.</p>
        </div>
    </header>
    <section class="wrap team-directory" aria-labelledby="team-directory-title">
        <h2 class="sr-only" id="team-directory-title">Membres de l’équipe</h2>
        <?php if ($members): ?>
            <?php partial('public-team-members', ['members' => $members, 'compact' => false]); ?>
        <?php else: ?>
            <p>Les portraits de l’équipe seront disponibles ici.</p>
            <a class="button primary" href="<?= e(url('/contact/')) ?>">Contacter l’agence</a>
        <?php endif; ?>
    </section>
</main>
