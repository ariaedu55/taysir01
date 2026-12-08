<?php
use App\Models\PublicShowcase;

$groups = [];
foreach (PublicShowcase::schedule() as $day => [$open, $close]) {
    $last = array_key_last($groups);
    $interval = $open === null ? null : [substr($open, 0, 5), substr($close, 0, 5)];
    if ($last !== null && $groups[$last][2] === $interval) {
        $groups[$last][1] = $day;
    } else {
        $groups[] = [$day, $day, $interval];
    }
}
$formatHour = static function (string $value): string {
    [$hour, $minute] = explode(':', $value);
    return (int) $hour . ' h' . ($minute === '00' ? '' : ' ' . $minute);
};
?>
<dl class="opening-hours">
    <?php foreach ($groups as [$first, $last, $interval]): ?>
        <?php $days = PublicShowcase::DAYS[$first] . ($first === $last ? '' : ' au ' . mb_strtolower(PublicShowcase::DAYS[$last])); ?>
        <div><dt><?= e($days) ?></dt><dd><?= e($interval === null ? 'Fermé' : $formatHour($interval[0]) . ' – ' . $formatHour($interval[1])) ?></dd></div>
    <?php endforeach; ?>
</dl>
