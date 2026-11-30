<?php
/**
 * Explorateur en cascade dans une page (docs/plan-refonte-gestion-3.md, étape 14) : conteneur du premier tableau,
 * configuration JSON et ressources. Les icônes viennent du serveur ; tout le texte est échappé par le navigateur.
 *
 * @var array $config  racine, contexte, niveaux, ouvrirNiveau?, ouvrirFiche?
 */
$config['icones'] = $config['icones'] ?? App\Services\ProspectionExplorateur::icones();
?>
<link rel="stylesheet" href="<?= e(asset('css/explorateur.css')) ?>">
<div class="x-racine" data-explorateur></div>
<script type="application/json" id="explorateur-config"><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset('js/explorateur.js')) ?>" defer></script>
