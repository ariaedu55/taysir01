<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\Access;
use App\Services\Audit;
use App\Services\Coquille;
use App\Services\Notifications;
use App\Services\Push\PushSettings;

/**
 * Notifications du compte connecté (équipe : /gestion/notifications/, client : /mon-espace/notifications/) et
 * appareils qui reçoivent les notifications push (/notifications/appareils/, JSON, jeton CSRF obligatoire).
 */
final class NotificationController extends Controller
{
    public function index(): void
    {
        $me = Auth::user();
        $staff = Access::isStaff($me);
        $data = [
            'notifications' => Notifications::recentes((int) $me['id']),
            'base' => Access::accueil($me) . 'notifications/',
            'pushPret' => PushSettings::enabled(),
            'appareils' => $this->appareils((int) $me['id']),
            'title' => 'Notifications',
            'active' => 'notifications',
            'styles' => [],
        ];
        if ($staff) {
            $data['coquille'] = Coquille::pour($me, 'notifications');
        }
        header('Cache-Control: no-store');
        $this->render('account/notifications', $data, $staff ? 'espace' : 'client');
    }

    /** Ouvre une notification : marquée lue, puis la page concernée (adresse interne seulement). */
    public function open(string $id): void
    {
        $me = Auth::user();
        $row = ctype_digit($id) ? Notifications::ouvrir((int) $me['id'], (int) $id) : null;
        if ($row === null) {
            $this->abort(404);
        }
        $url = (string) ($row['url'] ?? '');
        redirect_to(str_starts_with($url, '/') && !str_starts_with($url, '//') ? $url : Access::accueil($me) . 'notifications/');
    }

    public function readAll(): void
    {
        $me = Auth::user();
        Notifications::toutLire((int) $me['id']);
        Session::flash('_success', 'Toutes les notifications sont marquées comme lues.');
        redirect_to(Access::accueil($me) . 'notifications/');
    }

    /** Enregistre le jeton FCM de cet appareil pour le compte connecté (un jeton ne sert qu'à un compte). */
    public function register(): void
    {
        $me = Auth::user();
        $token = is_string($_POST['token'] ?? null) ? trim($_POST['token']) : '';
        if (!PushSettings::enabled() || $token === '' || strlen($token) > 1024 || !preg_match('/^[A-Za-z0-9_:\-.]+$/', $token)) {
            $this->json(['ok' => false, 'message' => 'Notifications push indisponibles ou jeton invalide.'], 422);
        }
        $label = mb_substr(self::appareil((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 120);
        Database::connection()->prepare('INSERT INTO push_devices (user_id, token_hash, token, label) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), token = VALUES(token), label = VALUES(label), last_seen_at = UTC_TIMESTAMP()')
            ->execute([(int) $me['id'], hash('sha256', $token), $token, $label]);
        Audit::log('appareil_push', 'compte', (string) $me['id'], ['action' => 'activation', 'appareil' => $label]);
        $this->json(['ok' => true, 'message' => 'Notifications activées sur cet appareil.']);
    }

    /** Retire cet appareil (jeton) ou un appareil de la liste (id), pour le compte connecté seulement. */
    public function unregister(): void
    {
        $me = Auth::user();
        $db = Database::connection();
        if (ctype_digit((string) ($_POST['id'] ?? ''))) {
            $db->prepare('DELETE FROM push_devices WHERE id = ? AND user_id = ?')->execute([(int) $_POST['id'], (int) $me['id']]);
        } elseif (is_string($_POST['token'] ?? null)) {
            $db->prepare('DELETE FROM push_devices WHERE token_hash = ? AND user_id = ?')->execute([hash('sha256', trim($_POST['token'])), (int) $me['id']]);
        }
        Audit::log('appareil_push', 'compte', (string) $me['id'], ['action' => 'retrait']);
        if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            $this->json(['ok' => true]);
        }
        Session::flash('_success', 'Appareil retiré : il ne recevra plus de notifications.');
        redirect_to(Access::accueil($me) . 'notifications/');
    }

    private function appareils(int $userId): array
    {
        try {
            $s = Database::connection()->prepare('SELECT id, label, created_at, last_seen_at FROM push_devices WHERE user_id = ? ORDER BY last_seen_at DESC');
            $s->execute([$userId]);

            return $s->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** Libellé lisible de l'appareil, sans conserver l'agent utilisateur complet. */
    private static function appareil(string $agent): string
    {
        $systeme = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iPhone ou iPad',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Appareil',
        };
        $navigateur = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'navigateur',
        };

        return $navigateur . ' · ' . $systeme;
    }

    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
