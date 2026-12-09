<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Services\Access;

/**
 * Page Paramètres (/gestion/parametres/), docs/plan-refonte-gestion-4.md, étape 23 : tous les réglages du système
 * regroupés en cartes par thème, au lieu d'une longue liste de liens dans le menu. Seules les cartes permises s'affichent.
 */
final class ParametresController extends EspaceController
{
    public const GROUPES = [
        ['Site vitrine', 'Informations visibles sur le site public.', [
            ['Horaires d’ouverture', 'Modifier les heures d’ouverture et de fermeture pour chaque jour.', 'clock', '/gestion/parametres/horaires/', 'parametres'],
            ['Équipe de la vitrine', 'Présenter les membres de l’équipe avec leur portrait, leur rôle et leurs missions.', 'users', '/gestion/parametres/equipe-vitrine/', 'parametres'],
        ]],
        ['Démarches et documents', 'Ce que les clients doivent fournir et ce que l’équipe leur écrit.', [
            ['Démarches et pièces', 'Pièces demandées par démarche, pays et motif, avec conseils d’expert et vérification.', 'folder', '/gestion/modeles/', 'modeles'],
            ['Modèles de messages', 'Textes prêts à envoyer par e-mail ou WhatsApp (pièce manquante, rappel, relance de paiement…).', 'chat', '/gestion/messages-modeles/', 'messages-modeles'],
        ]],
        ['Communication', 'Comment la plateforme prévient les clients et l’équipe.', [
            ['E-mails envoyés', 'File d’envoi, e-mails envoyés ou en échec.', 'send', '/gestion/e-mails/', 'e-mails'],
            ['Réglages e-mail (SMTP)', 'Serveur d’envoi, adresse d’expédition, e-mail d’essai.', 'send', '/gestion/reglages-e-mail/', 'e-mails'],
            ['Notifications push', 'Projet Firebase, appareils abonnés, essai d’envoi.', 'bell', '/gestion/notifications-push/', 'notifications-push'],
            ['Pop-ups d’accueil', 'Annonces et conseils montrés à l’entrée dans l’espace.', 'megaphone', '/gestion/pop-ups/', 'pop-ups'],
            ['Assistant IA', 'Clé du service, consignes et activation de l’assistant du site.', 'chat', '/gestion/assistant/', 'assistant'],
        ]],
        ['Données et sécurité', 'Qualité des fiches, traçabilité et durées de conservation.', [
            ['Fiches à rapprocher', 'Fiches clients en double à fusionner.', 'users', '/gestion/doublons/', 'doublons'],
            ['Journal d’audit', 'Connexions, accès refusés, modifications sensibles.', 'lock', '/gestion/journal/', 'journal'],
            ['Durées de conservation', 'Données à anonymiser ou à archiver selon leur ancienneté.', 'lock', '/gestion/conservation/', 'conservation'],
        ]],
    ];

    public function index(): void
    {
        $me = Auth::user();
        $groupes = [];
        $editorial = [];
        foreach (ShowcaseEditorController::GROUPS as $group => $label) {
            $editorial[] = [$label, 'Modifier les textes et les médias publics.', 'folder', '/gestion/parametres/contenu/' . $group . '/', 'parametres'];
        }
        $allGroups = self::GROUPES;
        array_splice($allGroups, 1, 0, [['Contenus publics', 'Gérer les sections, les annuaires et les publications de la vitrine.', $editorial]]);
        foreach ($allGroups as [$titre, $intro, $cartes]) {
            $cartes = array_values(array_filter($cartes, static fn (array $c): bool => Access::peut($me, $c[4])));
            if ($cartes !== []) {
                $groupes[] = [$titre, $intro, $cartes];
            }
        }
        $this->page('parametres', 'parametres', 'Paramètres', ['groupes' => $groupes]);
    }
}
