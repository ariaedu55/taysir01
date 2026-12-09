<?php if ($images): ?>
    <section class="wrap section" aria-label="Galerie de photos">
        <ul class="article-gallery">
            <?php foreach ($images as $photo): ?>
                <li><img src="<?= e(media_url($photo)) ?>" alt="" loading="lazy" decoding="async"></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
