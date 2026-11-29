<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Session;
use App\Services\Audit;
use App\Services\FormInput;
use App\Services\Notifications;
use App\Services\Push\FcmClient;
use App\Services\Push\PushSettings;
use DomainException;
use RuntimeException;
use Throwable;

/**
 * Notifications push (/gestion/notifications-push/), administrateur seulement (module notifications-push).
 * Configuration web Firebase et clé VAPID (publiques), fichier du compte de service (secret, jamais réaffiché),
 * test de la connexion à Google et notification d'essai vers ses propres appareils.
 */
final class PushSettingsController extends EspaceController
{
    private const PATH = '/gestion/notifications-push/';

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $s = PushSettings::read();
        $sa = PushSettings::serviceAccount();
        $this->page('push-settings', 'notifications-push', 'Notifications push', [
            'web' => $s['web'] ?? [],
            'vapid' => (string) ($s['vapid'] ?? ''),
            'enabled' => !empty($s['enabled']),
            'ready' => PushSettings::enabled(),
            'compte' => $sa !== null ? ['client_email' => $sa['client_email'], 'project_id' => $sa['project_id']] : null,
            'updatedAt' => $s['updated_at'] ?? null,
            'stats' => $this->stats(),
        ]);
    }

    public function save(): void
    {
        header('Cache-Control: private, no-store');
        match ($_POST['action'] ?? null) {
            'save' => $this->store(),
            'connexion' => $this->connexion(),
            'essai' => $this->essai(),
            default => $this->abort(400),
        };
    }

    private function store(): never
    {
        $web = [];
        foreach (PushSettings::WEB_FIELDS as $champ) {
            $web[$champ] = FormInput::text('web_' . $champ, 200);
        }
        $vapid = FormInput::text('vapid', 200);
        $errors = [];
        foreach (['apiKey', 'projectId', 'messagingSenderId', 'appId'] as $requis) {
            if ($web[$requis] === '' || !preg_match('/^[A-Za-z0-9:._\-]+$/', $web[$requis])) {
                $errors['web'] = 'Renseignez apiKey, projectId, messagingSenderId et appId (configuration web de Firebase).';
            }
        }
        if ($vapid !== '' && !preg_match('/^[A-Za-z0-9_\-]{80,100}$/', $vapid)) {
            $errors['vapid'] = 'La clé VAPID publique a un format inattendu (environ 88 caractères).';
        }
        $compte = null;
        $fichier = $_FILES['service_account'] ?? null;
        if (is_array($fichier) && ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($fichier['error'] !== UPLOAD_ERR_OK || $fichier['size'] > 20000 || !is_uploaded_file($fichier['tmp_name'])) {
                $errors['service_account'] = 'Fichier du compte de service illisible (JSON de 20 Ko au plus).';
            } else {
                try {
                    $compte = PushSettings::parseServiceAccount((string) file_get_contents($fichier['tmp_name']));
                    if ($web['projectId'] !== '' && $compte['project_id'] !== $web['projectId']) {
                        $errors['service_account'] = 'Le compte de service appartient au projet « ' . $compte['project_id'] . ' », pas à « ' . $web['projectId'] . ' ».';
                    }
                } catch (DomainException $exception) {
                    $errors['service_account'] = $exception->getMessage();
                }
            }
        }
        if ($errors !== []) {
            Session::flash('_old_input', array_combine(array_map(static fn ($k) => 'web_' . $k, array_keys($web)), $web) + ['vapid' => $vapid]);
            $this->back($errors, self::PATH);
        }
        try {
            PushSettings::save($web, $vapid, $compte, !empty($_POST['enabled']));
        } catch (RuntimeException $exception) {
            $this->back(['reglages' => $exception->getMessage()], self::PATH);
        }
        Audit::log('reglages_push', 'push', $web['projectId'], ['action' => 'enregistrement', 'compte_service' => $compte !== null ? 'remplace' : 'inchange', 'actif' => !empty($_POST['enabled'])]);
        Session::flash('_success', 'Réglages enregistrés.' . (PushSettings::enabled() ? ' Les notifications push sont prêtes : activez-les sur vos appareils depuis la page Notifications.' : ''));
        redirect_to(self::PATH);
    }

    /** Vérifie que Google accepte le compte de service (jeton d'accès), sans rien envoyer. */
    private function connexion(): never
    {
        try {
            FcmClient::accessToken(true);
        } catch (Throwable $exception) {
            Audit::log('reglages_push', 'push', 'connexion', ['resultat' => 'echec']);
            $this->back(['test' => 'Échec : ' . mb_substr($exception->getMessage(), 0, 250)], self::PATH);
        }
        Audit::log('reglages_push', 'push', 'connexion', ['resultat' => 'ok']);
        Session::flash('_success', 'Connexion à Firebase réussie : Google accepte le compte de service.');
        redirect_to(self::PATH);
    }

    /** Notification d'essai vers les appareils de l'administrateur connecté. */
    private function essai(): never
    {
        $me = Auth::user();
        Notifications::notify([(int) $me['id']], 'essai', 'Notification d’essai', 'Les notifications push de Taysir fonctionnent sur cet appareil.', '/gestion/notifications/');
        [$envoyees, $echecs] = Notifications::deliver(20);
        Session::flash($envoyees > 0 ? '_success' : '_notice', $envoyees > 0
            ? 'Notification d’essai envoyée à ' . $envoyees . ' appareil(s).'
            : 'Aucun appareil n’a reçu la notification. Activez d’abord les notifications sur cet appareil (page Notifications).' . ($echecs > 0 ? ' Un envoi a échoué : voir l’état de la file.' : ''));
        redirect_to(self::PATH);
    }

    private function stats(): array
    {
        try {
            $db = \App\Core\Database::connection();

            return [
                'appareils' => (int) $db->query('SELECT COUNT(*) FROM push_devices')->fetchColumn(),
                'comptes' => (int) $db->query('SELECT COUNT(DISTINCT user_id) FROM push_devices')->fetchColumn(),
                'file' => $db->query('SELECT status, COUNT(*) FROM push_outbox GROUP BY status')->fetchAll(\PDO::FETCH_KEY_PAIR),
                'erreur' => $db->query("SELECT last_error FROM push_outbox WHERE last_error IS NOT NULL ORDER BY id DESC LIMIT 1")->fetchColumn() ?: null,
            ];
        } catch (Throwable) {
            return ['appareils' => 0, 'comptes' => 0, 'file' => [], 'erreur' => null];
        }
    }
}
