<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\User;
use App\Services\Access;
use App\Services\Audit;
use App\Services\Coquille;
use App\Services\FormInput;
use App\Services\Notifier;
use App\Services\ProfileActivity;
use DomainException;
use PDOException;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $this->profilePage(false);
    }

    public function edit(): void
    {
        $this->profilePage(true);
    }

    private function profilePage(bool $editing): void
    {
        $account = Auth::user();
        $staff = Access::isStaff($account);
        $data = [
            'account' => $account,
            'profilePath' => $this->path($account),
            'title' => $editing ? 'Modifier mon profil' : 'Mon profil',
            'active' => 'profil',
            'styles' => ['css/profile.css'],
        ];
        if ($editing) {
            $data['scripts'] = ['js/auth.js'];
        } else {
            $data['activity'] = ProfileActivity::forAccount($account);
        }
        if ($staff) {
            $data['coquille'] = Coquille::pour($account, 'profil');
            if ($editing) {
                array_unshift($data['styles'], 'css/auth.css');
            }
        }
        header('Cache-Control: no-store');
        $this->render($editing ? 'account/profile-edit' : 'account/profile', $data, $staff ? 'espace' : 'client');
    }

    public function update(): void
    {
        $account = Auth::user();
        $id = (int) $account['id'];
        $phone = FormInput::phone('phone');
        $data = [
            'first_name' => FormInput::text('first_name', 80),
            'last_name' => FormInput::text('last_name', 80),
            'email' => User::normalizeEmail(FormInput::text('email', 190)),
            'phone' => $phone === '' ? null : $phone,
        ];
        $errors = [];
        if ($data['first_name'] === '') {
            $errors['first_name'] = 'Indiquez votre prénom.';
        }
        if ($data['last_name'] === '') {
            $errors['last_name'] = 'Indiquez votre nom.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Indiquez une adresse e-mail valide.';
        }
        if (FormInput::text('phone', 30) !== '' && !FormInput::validPhone($phone)) {
            $errors['phone'] = 'Indiquez un numéro de téléphone complet.';
        }
        if ($errors !== []) {
            $this->invalid($account, 'coordonnees', $errors, $data);
        }

        $locked = Auth::lockedFor() > 0;
        if ($locked && $data['email'] !== User::normalizeEmail($account['email'])) {
            $this->invalid($account, 'coordonnees', ['email_password' => 'Trop de tentatives. Réessayez dans quelques minutes.'], $data);
        }
        try {
            $emailChanged = User::updateProfile($id, $data, $locked ? '' : $this->secret('email_password'));
        } catch (DomainException $exception) {
            Auth::recordFailure();
            $this->invalid($account, 'coordonnees', ['email_password' => $exception->getMessage()], $data);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }
            $this->invalid($account, 'coordonnees', ['email' => 'Cette adresse e-mail est déjà utilisée.'], $data);
        }
        if ($emailChanged) {
            $this->renewSession();
        }
        Audit::log('profil_modifie', 'compte', (string) $id, ['email_modifie' => $emailChanged]);
        Session::flash('_success', 'Vos coordonnées ont été enregistrées.');
        redirect_to($this->path($account));
    }

    public function password(): void
    {
        $account = Auth::user();
        $id = (int) $account['id'];
        $password = $this->secret('password');
        $errors = User::passwordErrors($password, $this->secret('password_confirmation'));
        if ($errors !== []) {
            $this->invalid($account, 'mot-de-passe', $errors);
        }
        if (Auth::lockedFor() > 0) {
            $this->invalid($account, 'mot-de-passe', ['current_password' => 'Trop de tentatives. Réessayez dans quelques minutes.']);
        }
        try {
            User::changePassword($id, $this->secret('current_password'), $password);
        } catch (DomainException $exception) {
            Auth::recordFailure();
            $this->invalid($account, 'mot-de-passe', ['current_password' => $exception->getMessage()]);
        }

        $this->renewSession();
        Audit::log('mot_de_passe_modifie', 'compte', (string) $id);
        Notifier::passwordChanged($account);
        Session::flash('_success', 'Votre mot de passe a été modifié.');
        redirect_to($this->path($account));
    }

    private function path(array $account): string
    {
        return Access::accueil($account) . 'profil/';
    }

    private function secret(string $field): string
    {
        return is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    }

    private function invalid(array $account, string $section, array $errors, array $old = []): never
    {
        Session::flash('_errors', $errors);
        Session::flash('_old_input', array_map(static fn ($value) => $value ?? '', $old));
        redirect_to($this->path($account) . 'modifier/#' . $section);
    }

    private function renewSession(): void
    {
        Auth::clearFailures();
        Session::regenerate();
        Session::forget('_csrf');
    }
}
