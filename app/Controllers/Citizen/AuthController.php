<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Auth;
use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\AccountService;

/** AuthController — login / registration / logout (C-02, SEC-06/07). */
final class AuthController
{
    public static function loginForm(): void
    {
        if (!Rbac::isGuest()) {
            Response::redirect(url('dashboard'));
        }
        View::render('citizen', 'login', [
            'routeKey' => 'login', 'space' => 'citizen', 'pageTitle' => t('auth.login.title'),
        ]);
    }

    public static function login(): void
    {
        Csrf::guard();
        $input = Validator::pick($_POST, ['email', 'password']);
        $ok = Auth::login((string) $input['email'], (string) $input['password']);
        if ($ok) {
            Session::flash(['type' => 'ok', 'key' => 'auth.login.success']);
            Response::redirect(url(Rbac::role() === 'citizen' ? 'dashboard' : self::spaceHome((string) Rbac::role())));
        }
        Response::redirect(url('login'));
    }

    public static function registerForm(): void
    {
        if (!Rbac::isGuest()) {
            Response::redirect(url('dashboard'));
        }
        View::render('citizen', 'register', [
            'routeKey' => 'register', 'space' => 'citizen', 'pageTitle' => t('auth.register.title'),
        ]);
    }

    public static function register(): void
    {
        Csrf::guard();
        // SEC-07: registration performs an Argon2id hash + two inserts, so it
        // needs the same fixed-window flood guard as the public submission routes.
        if (!\App\Core\RateLimiter::allow('register', \App\Core\Client::ip(), 5, 3600)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
            Response::redirect(url('register'));
        }
        $input = Validator::pick($_POST, ['email', 'password', 'full_name']);
        try {
            $id = AccountService::registerCitizen(
                (string) $input['email'],
                (string) $input['password'],
                $input['full_name'] !== null ? (string) $input['full_name'] : null
            );
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
            Response::redirect(url('register'));
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('register'));
        }
        Auth::login((string) $input['email'], (string) $input['password']);
        Response::redirect(url('dashboard'));
    }

    /** GET logout is a no-op redirect (audit fix: logout must not fire on GET). */
    public static function logoutGet(): void
    {
        Response::redirect(url(Rbac::isGuest() ? 'home' : 'dashboard'));
    }

    /** POST logout with CSRF (SEC-03): the only way to end a session.
     * Reachable by EVERY role — the route is not space-gated; guests are
     * redirected home without touching the CSRF guard. */
    public static function logout(): void
    {
        if (Rbac::isGuest()) {
            Response::redirect(url('home'));
        }
        Csrf::guard();
        Auth::logout();
        Session::start();
        Session::flash(['type' => 'ok', 'key' => 'nav.logout']);
        Response::redirect(url('home'));
    }

    private static function spaceHome(string $role): string
    {
        return match ($role) {
            'mediateur' => 'med',
            'technical_admin' => 'tech',
            default => 'dashboard',
        };
    }
}
