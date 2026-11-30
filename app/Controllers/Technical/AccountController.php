<?php
declare(strict_types=1);

namespace App\Controllers\Technical;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\TechnicalService;

/** AccountController — institutional accounts (T-01, SEC-01/SEC-11). */
final class AccountController
{
    public static function list(): void
    {
        Rbac::requireSpace('technical_admin');
        View::render('technical', 'accounts', [
            'routeKey' => 'tech/accounts', 'space' => 'technical',
            'pageTitle' => t('tech.accounts.title'),
            'rows' => TechnicalService::accounts(),
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('technical_admin');
        Csrf::guard();
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        try {
            switch ($action) {
                case 'create':
                    $in = Validator::pick($_POST, ['email', 'password', 'role', 'full_name']);
                    TechnicalService::createAccount(
                        (string) $in['email'], (string) $in['password'], (string) $in['role'],
                        $in['full_name'] !== null ? (string) $in['full_name'] : null
                    );
                    break;
                case 'disable': TechnicalService::setStatus($id, 'disabled'); break;
                case 'enable': TechnicalService::setStatus($id, 'active'); break;
                case 'reset': TechnicalService::resetPassword($id, (string) ($_POST['password'] ?? '')); break;
                default: throw new AppException('val.in');
            }
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('tech/accounts'));
    }
}
