<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\AccountService;
use App\Services\NotificationService;

/** AccountController — citizen dashboard, profile, notifications (C-10..C-12). */
final class AccountController
{
    public static function dashboard(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        $records = AccountService::citizenRecords($uid);
        $complaints = $records['complaints'] ?? [];
        $reports = $records['reports'] ?? [];
        $receptions = $records['receptions'] ?? [];
        $statusCount = static function (array $rows, array $statuses): int {
            $n = 0;
            foreach ($rows as $row) {
                if (in_array((string) ($row['status'] ?? ''), $statuses, true)) {
                    $n++;
                }
            }
            return $n;
        };
        $stats = [
            'complaints' => count($complaints),
            'reports' => count($reports),
            'receptions' => count($receptions),
            'total' => count($complaints) + count($reports) + count($receptions),
            'under_review' => $statusCount($complaints, ['UNDER_REVIEW'])
                + $statusCount($reports, ['UNDER_VERIFICATION']),
            'needs_information' => $statusCount($complaints, ['NEEDS_INFORMATION']),
            'responded' => $statusCount($complaints, ['RESPONSE_SENT']),
            'closed' => $statusCount($complaints, ['CLOSED', 'REJECTED'])
                + $statusCount($reports, ['VERIFIED', 'UNCONFIRMED']),
            'pending_receptions' => $statusCount($receptions, ['SUBMITTED', 'UNDER_REVIEW']),
            'unread' => NotificationService::unreadCount($uid),
        ];
        View::render('citizen', 'dashboard', [
            'routeKey' => 'dashboard', 'space' => 'citizen',
            'pageTitle' => t('dash_c.my_records'),
            'records' => $records,
            'stats' => $stats,
            'unread' => $stats['unread'],
        ]);
    }

    public static function profile(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        View::render('citizen', 'profile', [
            'routeKey' => 'profile', 'space' => 'citizen', 'pageTitle' => t('profile.title'),
            'profile' => AccountService::profile($uid),
            'communes' => \App\Controllers\Citizen\PageController::communes(),
        ]);
    }

    public static function saveProfile(): void
    {
        Rbac::requireSpace('citizen');
        Csrf::guard();
        $input = Validator::pick($_POST, [
            'nin', 'date_of_birth', 'place_of_birth', 'gender', 'phone', 'wilaya', 'commune',
        ]);
        try {
            AccountService::updateProfile(Rbac::userId(), $input);
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
            Response::redirect(url('profile'));
        } catch (\App\Core\AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('profile'));
        }
        Session::flash(['type' => 'ok', 'key' => 'profile.save']);
        Response::redirect(url('profile'));
    }

    public static function notifications(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        View::render('citizen', 'notifications', [
            'routeKey' => 'notifications', 'space' => 'citizen',
            'pageTitle' => t('notif.title'),
            'rows' => NotificationService::forUser($uid),
        ]);
    }

    public static function markNotificationsRead(): void
    {
        Rbac::requireSpace('citizen');
        Csrf::guard();
        NotificationService::markAllRead(Rbac::userId());
        Response::redirect(url('notifications'));
    }
}
