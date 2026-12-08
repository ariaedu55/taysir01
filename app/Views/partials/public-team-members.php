<ul class="team-roster<?= $compact ? ' team-roster-compact' : '' ?>">
    <?php foreach ($members as $member): ?>
        <li class="team-profile">
            <?php if ($member['has_photo']): ?>
                <img class="team-portrait" src="<?= e(url('/equipe/photo/' . $member['id'] . '/')) ?>" alt="" loading="lazy" decoding="async" width="720" height="720">
            <?php else: ?>
                <span class="team-portrait team-portrait-fallback" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($member['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <div class="team-profile-copy">
                <h3><?= e($member['name']) ?></h3>
                <p class="team-role"><?= e($member['role_label']) ?></p>
                <?php if (!$compact): ?>
                    <p class="team-bio"><?= e($member['description']) ?></p>
                    <h4>Missions</h4>
                    <ul class="team-missions">
                        <?php foreach (preg_split('/\R/u', $member['missions'], -1, PREG_SPLIT_NO_EMPTY) as $mission): ?>
                            <li><?= e($mission) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
