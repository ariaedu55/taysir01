<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Session;
use App\Services\Audit;
use App\Services\FormInput;
use App\Services\Mail\Mailer;
use App\Services\Mail\MailSettings;
use RuntimeException;
use Throwable;

/**
 * Réglages d'envoi des e-mails (/gestion/reglages-e-mail/), administrateur seulement (module e-mails).
 * Enregistrer, envoyer un e-mail d'essai à l'administrateur, désactiver l'envoi réel (retour au journal).
 */
final class MailSettingsController extends EspaceController
{
    private const PATH = '/gestion/reglages-e-mail/';

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $stored = MailSettings::read();
        $mail = config('mail');
        $this->page('mail-settings', 'e-mails', 'Réglages e-mail', [
            'stored' => $stored,
            'driver' => (string) $mail['driver'],
            'smtp' => $mail['smtp'] ?? [],
            'from' => $mail['from'] ?? [],
            'agency' => (string) ($mail['agency'] ?? ''),
            'sendImmediately' => (bool) ($mail['send_immediately'] ?? true),
            'me' => Auth::user(),
        ]);
    }

    public function save(): void
    {
        header('Cache-Control: private, no-store');
        $action = $_POST['action'] ?? null;
        match ($action) {
            'save' => $this->store(),
            'test' => $this->test(),
            'disable' => $this->disable(),
            default => $this->abort(400),
        };
    }

    private function store(): never
    {
        $settings = [
            'enabled' => !empty($_POST['enabled']),
            'host' => strtolower(FormInput::text('host', 190)),
            'port' => (int) FormInput::text('port', 5),
            'encryption' => FormInput::text('encryption', 10),
            'username' => FormInput::text('username', 190),
            'password' => is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
            'from_address' => strtolower(FormInput::text('from_address', 190)),
            'from_name' => FormInput::text('from_name', 120),
            'agency' => strtolower(FormInput::text('agency', 190)),
            'send_immediately' => ($_POST['send_immediately'] ?? '1') === '1',
        ];
        $errors = [];
        if ($settings['host'] === '' || !preg_match('/^[a-z0-9.-]+$/', $settings['host'])) {
            $errors['host'] = 'Indiquez le serveur SMTP (ex. smtp.gmail.com).';
        }
        if ($settings['port'] < 1 || $settings['port'] > 65535) {
            $errors['port'] = 'Indiquez un port entre 1 et 65535 (587 ou 465 en général).';
        }
        if (!isset(MailSettings::ENCRYPTIONS[$settings['encryption']])) {
            $errors['encryption'] = 'Choisissez le chiffrement.';
        }
        if (!filter_var($settings['from_address'], FILTER_VALIDATE_EMAIL)) {
            $errors['from_address'] = 'Indiquez l’adresse d’expédition.';
        }
        if ($settings['agency'] !== '' && !filter_var($settings['agency'], FILTER_VALIDATE_EMAIL)) {
            $errors['agency'] = 'Adresse de l’agence invalide.';
        }
        if (strlen($settings['password']) > 512 || str_contains($settings['password'], "\0")) {
            $errors['password'] = 'Mot de passe invalide.';
        }
        if ($errors !== []) {
            unset($settings['password']);
            Session::flash('_old_input', $settings);
            $this->back($errors, self::PATH);
        }
        $settings['from_name'] = $settings['from_name'] ?: 'Taysir Orientation Voyage';
        try {
            MailSettings::save($settings);
        } catch (RuntimeException $exception) {
            $this->back(['reglages' => $exception->getMessage()], self::PATH);
        }
        Audit::log('reglages_email', 'e-mail', 'smtp', ['action' => 'enregistrement', 'envoi_reel' => $settings['enabled'], 'serveur' => $settings['host']]);
        Session::flash('_success', $settings['enabled']
            ? 'Réglages enregistrés : l’envoi réel est activé. Envoyez un e-mail d’essai pour vérifier.'
            : 'Réglages enregistrés. L’envoi réel reste désactivé : les e-mails sont écrits dans le journal.');
        redirect_to(self::PATH);
    }

    /** E-mail d'essai envoyé tout de suite à l'administrateur, avec les réglages actuels ; l'erreur exacte est affichée. */
    private function test(): never
    {
        $me = Auth::user();
        $driver = (string) config('mail.driver');
        try {
            Mailer::send([
                'recipient' => (string) $me['email'],
                'recipient_name' => $me['first_name'] . ' ' . $me['last_name'],
                'reply_to' => null,
                'subject' => 'Essai d’envoi — Taysir Orientation Voyage',
                'html' => '<p>Bonjour ' . e((string) $me['first_name']) . ',</p><p>Cet e-mail confirme que les réglages d’envoi de la plateforme Taysir fonctionnent.</p>',
                'text' => "Bonjour {$me['first_name']},\n\nCet e-mail confirme que les réglages d’envoi de la plateforme Taysir fonctionnent.",
                'kind' => 'essai',
            ]);
        } catch (Throwable $exception) {
            Audit::log('reglages_email', 'e-mail', 'smtp', ['action' => 'essai', 'resultat' => 'echec']);
            // Le message du client SMTP ne contient jamais le mot de passe
            $this->back(['essai' => 'Échec de l’envoi : ' . mb_substr($exception->getMessage(), 0, 300)], self::PATH);
        }
        Audit::log('reglages_email', 'e-mail', 'smtp', ['action' => 'essai', 'resultat' => 'envoye', 'mode' => $driver]);
        Session::flash('_success', $driver === 'log'
            ? 'Envoi réel désactivé : l’e-mail d’essai a été écrit dans le journal, pas envoyé. Activez l’envoi réel pour un vrai essai.'
            : 'E-mail d’essai envoyé à ' . $me['email'] . '. Vérifiez votre boîte de réception (et les indésirables).');
        redirect_to(self::PATH);
    }

    private function disable(): never
    {
        $stored = MailSettings::read();
        if ($stored === null) {
            redirect_to(self::PATH);
        }
        $stored['enabled'] = false;
        $stored['password'] = '';
        try {
            MailSettings::save($stored); // mot de passe vide : celui enregistré est gardé
        } catch (RuntimeException $exception) {
            $this->back(['reglages' => $exception->getMessage()], self::PATH);
        }
        Audit::log('reglages_email', 'e-mail', 'smtp', ['action' => 'desactivation']);
        Session::flash('_success', 'Envoi réel désactivé : les e-mails sont écrits dans le journal.');
        redirect_to(self::PATH);
    }
}
