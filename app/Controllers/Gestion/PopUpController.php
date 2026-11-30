<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Session;
use App\Services\Audit;
use App\Services\FormInput;

/**
 * Modèles de pop-ups d'accueil (/gestion/pop-ups/), administrateur : annonces et conseils montrés aux clients,
 * à l'équipe ou à tous, entre deux dates. Les pop-ups de situation (dossiers, rappels…) sont automatiques
 * (app/Services/PopUps.php).
 */
final class PopUpController extends EspaceController
{
    private const PATH = '/gestion/pop-ups/';
    public const AUDIENCES = ['clients' => 'Clients', 'equipe' => 'Équipe', 'tous' => 'Tout le monde'];
    public const TONS = ['info' => 'Annonce (bleu)', 'conseil' => 'Conseil (violet)', 'succes' => 'Bonne nouvelle (vert)', 'attention' => 'Important (orange)'];

    public function index(): void
    {
        $db = Database::connection();
        $edition = null;
        if (ctype_digit((string) ($_GET['modifier'] ?? ''))) {
            $s = $db->prepare('SELECT * FROM popup_messages WHERE id = ?');
            $s->execute([(int) $_GET['modifier']]);
            $edition = $s->fetch() ?: null;
        }
        $this->page('pop-ups', 'pop-ups', 'Pop-ups d’accueil', [
            'modeles' => $db->query('SELECT m.*, u.first_name, u.last_name FROM popup_messages m LEFT JOIN users u ON u.id = m.created_by
                ORDER BY m.active DESC, m.id DESC')->fetchAll(),
            'edition' => $edition,
            'today' => date('Y-m-d'),
        ]);
    }

    public function save(): void
    {
        match ($_POST['action'] ?? null) {
            'save' => $this->store(),
            'toggle' => $this->toggle(),
            'delete' => $this->delete(),
            default => $this->abort(400),
        };
    }

    private function store(): never
    {
        $id = ctype_digit((string) ($_POST['id'] ?? '')) ? (int) $_POST['id'] : null;
        $data = [
            'title' => FormInput::text('title', 120),
            'body' => FormInput::multiline('body', 600),
            'audience' => (string) ($_POST['audience'] ?? ''),
            'tone' => (string) ($_POST['tone'] ?? ''),
            'button_label' => FormInput::text('button_label', 60),
            'button_url' => FormInput::text('button_url', 255),
            'starts_on' => FormInput::text('starts_on', 10),
            'ends_on' => FormInput::text('ends_on', 10),
        ];
        $errors = [];
        if (mb_strlen($data['title']) < 3) {
            $errors['title'] = 'Donnez un titre (3 caractères au moins).';
        }
        if (mb_strlen($data['body']) < 10) {
            $errors['body'] = 'Écrivez le message (10 caractères au moins).';
        }
        if (!isset(self::AUDIENCES[$data['audience']])) {
            $errors['audience'] = 'Choisissez le public.';
        }
        if (!isset(self::TONS[$data['tone']])) {
            $errors['tone'] = 'Choisissez le ton.';
        }
        if (($data['button_label'] === '') !== ($data['button_url'] === '')) {
            $errors['button_url'] = 'Le bouton demande un libellé et une adresse.';
        } elseif ($data['button_url'] !== '' && (!str_starts_with($data['button_url'], '/') || str_starts_with($data['button_url'], '//'))) {
            $errors['button_url'] = 'Indiquez une adresse du site qui commence par « / » (ex. /rendez_vous_orientation/).';
        }
        foreach (['starts_on', 'ends_on'] as $champ) {
            if ($data[$champ] !== '' && FormInput::date($data[$champ]) === null) {
                $errors[$champ] = 'Date invalide.';
            }
        }
        if ($data['starts_on'] !== '' && $data['ends_on'] !== '' && $data['ends_on'] < $data['starts_on']) {
            $errors['ends_on'] = 'La fin doit suivre le début.';
        }
        if ($errors !== []) {
            Session::flash('_old_input', $data);
            $this->back($errors, self::PATH . ($id ? '?modifier=' . $id : ''));
        }
        $valeurs = [$data['title'], $data['body'], $data['audience'], $data['tone'], $data['button_label'] ?: null, $data['button_url'] ?: null,
            $data['starts_on'] ?: null, $data['ends_on'] ?: null];
        $db = Database::connection();
        if ($id !== null) {
            $db->prepare('UPDATE popup_messages SET title = ?, body = ?, audience = ?, tone = ?, button_label = ?, button_url = ?, starts_on = ?, ends_on = ? WHERE id = ?')
                ->execute([...$valeurs, $id]);
        } else {
            $db->prepare('INSERT INTO popup_messages (title, body, audience, tone, button_label, button_url, starts_on, ends_on, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([...$valeurs, (int) Auth::user()['id']]);
            $id = (int) $db->lastInsertId();
        }
        Audit::log('pop_up', 'pop-up', (string) $id, ['action' => 'enregistrement', 'public' => $data['audience']]);
        Session::flash('_success', 'Pop-up enregistré. Il s’affichera à la prochaine entrée dans l’espace (« Voir mon point du jour » pour l’essayer).');
        redirect_to(self::PATH);
    }

    private function toggle(): never
    {
        $id = (int) ($_POST['id'] ?? 0);
        Database::connection()->prepare('UPDATE popup_messages SET active = 1 - active WHERE id = ?')->execute([$id]);
        Audit::log('pop_up', 'pop-up', (string) $id, ['action' => 'activation']);
        Session::flash('_success', 'Diffusion mise à jour.');
        redirect_to(self::PATH);
    }

    private function delete(): never
    {
        $id = (int) ($_POST['id'] ?? 0);
        Database::connection()->prepare('DELETE FROM popup_messages WHERE id = ?')->execute([$id]);
        Audit::log('pop_up', 'pop-up', (string) $id, ['action' => 'suppression']);
        Session::flash('_success', 'Pop-up supprimé.');
        redirect_to(self::PATH);
    }
}
