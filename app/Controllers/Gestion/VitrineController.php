<?php

declare(strict_types=1);

namespace App\Controllers\Gestion;

use App\Core\Session;
use App\Models\PublicShowcase;
use App\Services\Audit;
use DomainException;

final class VitrineController extends EspaceController
{
    private const HOURS = '/gestion/parametres/horaires/';
    private const TEAM = '/gestion/parametres/equipe-vitrine/';

    public function hours(): void
    {
        $this->page('vitrine-horaires', 'parametres', 'Horaires de la vitrine', [
            'hours' => Session::get('_vitrine_hours') ?? PublicShowcase::schedule(),
            'error' => Session::get('_vitrine_error'),
            'styles' => ['css/gestion-vitrine.css'],
        ]);
    }

    public function saveHours(): void
    {
        $form = is_array($_POST['hours'] ?? null) ? $_POST['hours'] : [];
        $hours = [];
        $shown = [];
        $invalid = [];
        foreach (PublicShowcase::DAYS as $day => $label) {
            $row = is_array($form[$day] ?? null) ? $form[$day] : [];
            $open = is_string($row['open'] ?? null) ? $row['open'] : '';
            $close = is_string($row['close'] ?? null) ? $row['close'] : '';
            if (($row['closed'] ?? null) === '1') {
                $hours[$day] = $shown[$day] = [null, null];
                continue;
            }
            $shown[$day] = [substr($open, 0, 5), substr($close, 0, 5)];
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $open)
                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $close) || $open >= $close) {
                $invalid[] = $label;
            }
            $hours[$day] = [$open, $close];
        }
        if ($invalid) {
            Session::flash('_vitrine_hours', $shown);
            Session::flash('_vitrine_error', 'Renseignez une ouverture avant la fermeture ou cochez « Fermé » pour : ' . implode(', ', $invalid) . '.');
            redirect_to(self::HOURS);
        }
        PublicShowcase::saveSchedule($hours);
        Audit::log('vitrine_horaires', 'vitrine', 'horaires');
        Session::flash('_success', 'Horaires publics mis à jour.');
        redirect_to(self::HOURS);
    }

    public function team(): void
    {
        $members = PublicShowcase::members(false);
        $id = max(0, (int) $this->filter('membre'));
        $member = null;
        foreach ($members as $row) {
            if ((int) $row['id'] === $id) {
                $member = $row;
                break;
            }
        }
        if ($id && !$member) {
            $this->abort(404);
        }
        $this->page('vitrine-equipe', 'parametres', 'Équipe de la vitrine', [
            'members' => $members,
            'member' => (Session::get('_vitrine_member') ?? []) + ($member ?? []),
            'error' => Session::get('_vitrine_error'),
            'styles' => ['css/gestion-vitrine.css'],
        ]);
    }

    public function saveMember(): void
    {
        $id = max(0, (int) ($_POST['id'] ?? 0));
        $back = self::TEAM . ($id ? '?membre=' . $id : '');
        if ($id && !in_array($id, array_map('intval', array_column(PublicShowcase::members(false), 'id')), true)) {
            $this->abort(404);
        }
        $fields = [];
        foreach (['name', 'role_label', 'description', 'missions'] as $key) {
            $fields[$key] = is_string($_POST[$key] ?? null) ? trim(mb_scrub($_POST[$key], 'UTF-8')) : '';
        }
        $position = filter_var($_POST['position'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
        $published = (int) (($_POST['published'] ?? null) === '1');
        try {
            foreach (['name' => 120, 'role_label' => 140, 'description' => 1500, 'missions' => 700] as $key => $limit) {
                if ($fields[$key] === '' || mb_strlen($fields[$key]) > $limit) {
                    throw new DomainException('Renseignez le nom, le rôle, la description et les missions en respectant les longueurs indiquées.');
                }
            }
            if ($position === false) {
                throw new DomainException('L’ordre d’affichage doit être compris entre 0 et 9 999.');
            }
            $photo = self::uploadedPhoto($_FILES['photo'] ?? []);
        } catch (DomainException $error) {
            Session::flash('_vitrine_error', $error->getMessage());
            Session::flash('_vitrine_member', $fields + ['position' => $position ?: 0, 'published' => $published]);
            redirect_to($back);
        }
        $id = PublicShowcase::saveMember($id, [...array_values($fields), $position, $published], $photo, ($_POST['remove_photo'] ?? null) === '1');
        Audit::log('vitrine_equipe', 'vitrine', (string) $id, ['publie' => (bool) $published]);
        Session::flash('_success', $published ? 'Profil publié sur la vitrine.' : 'Profil enregistré en brouillon.');
        redirect_to(self::TEAM . '?membre=' . $id);
    }

    public function preview(string $id): void
    {
        \App\Controllers\PublicTeamController::sendPhoto(PublicShowcase::photo((int) $id, false));
    }

    private static function uploadedPhoto(array $file): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('Choisissez une photo de 5 Mo maximum.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] < 120 || $info[1] < 120 || $info[0] * $info[1] > 16000000) {
            throw new DomainException('Choisissez une photo JPEG, PNG ou WebP de 120 pixels minimum par côté et de 16 mégapixels maximum.');
        }
        if (!function_exists('imagewebp')) {
            throw new DomainException('La conversion des photos est indisponible. Activez l’extension PHP GD avec WebP.');
        }
        $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));
        if (!$image) {
            throw new DomainException('La photo est illisible.');
        }
        if (max($info[0], $info[1]) > 1000) {
            $image = imagescale($image, (int) round($info[0] * 1000 / max($info[0], $info[1])));
        }
        if (!$image) {
            throw new DomainException('Le redimensionnement de la photo a échoué.');
        }
        ob_start();
        try {
            imagewebp($image, null, 82);
        } finally {
            $data = ob_get_clean();
        }
        if (!is_string($data) || substr($data, 8, 4) !== 'WEBP') {
            throw new DomainException('La conversion de la photo a échoué.');
        }
        return $data;
    }
}
