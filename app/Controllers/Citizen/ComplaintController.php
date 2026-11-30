<?php
declare(strict_types=1);

namespace App\Controllers\Citizen;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\Validator;
use App\Core\ValidationException;
use App\Core\View;
use App\Services\ComplaintService;
use App\Services\NotificationService;

/** ComplaintController — submission, success panel, owner detail, replies. */
final class ComplaintController
{
    public static function showForm(): void
    {
        $dict = ComplaintService::dictionaries();
        View::render('citizen', 'complaint_wizard', [
            'routeKey' => 'complaint/submit', 'space' => 'citizen',
            'pageTitle' => t('complaint.title'),
            'categories' => $dict['categories'],
            'communes' => $dict['communes'],
        ]);
    }

    public static function submit(): void
    {
        Csrf::guard();
        // W-18: flood guard for the public submission endpoint (12/hour per IP)
        if (!\App\Core\RateLimiter::allow('complaint.submit', \App\Core\Client::ip(), 12, 3600)) {
            Session::flash(['type' => 'err', 'key' => 'val.rate.limited']);
            Response::redirect(url('complaint/submit'));
        }
        $input = Validator::pick($_POST, [
            'type', 'category', 'anonymity', 'parent_ref', 'parent_secret', 'contact_name', 'contact_phone',
            'contact_email', 'wilaya', 'commune', 'incident_location', 'occurred_on', 'description', 'subject',
        ]);
        if (($input['subject'] ?? '') !== '') {
            $input['description'] = trim((string) $input['subject'] . "\n" . (string) ($input['description'] ?? ''));
        }
        unset($input['subject']);
        $userId = Rbac::isGuest() ? null : Rbac::userId();
        try {
            $result = ComplaintService::create($input, $_FILES, $userId);
            if (isset($_FILES['voice']) && ($_POST['voice_consent'] ?? '') === '1') {
                \App\Services\VoiceRecordingService::store(
                    $_FILES['voice'], 'complaint', (int) $result['id'], $userId, true,
                    isset($_POST['voice_duration']) ? (int) $_POST['voice_duration'] : null
                );
            }
            // A PDF failure must never lose a successfully stored complaint.
            try {
                \App\Services\DocumentIssuingService::generateComplaintReceipt((int) $result['id'], $userId);
            } catch (\Throwable $e) {
                \App\Core\Logger::toFile('fatal', 'receipt generation failed: ' . $e->getMessage());
            }
        } catch (ValidationException $e) {
            $stepMap = [
                'type' => 0, 'category' => 0, 'parent_ref' => 0, 'parent_secret' => 0,
                'anonymity' => 1, 'contact_name' => 1, 'contact_phone' => 1, 'contact_email' => 1,
                'wilaya' => 2, 'commune' => 2, 'incident_location' => 2, 'occurred_on' => 2,
                'subject' => 2, 'description' => 2, 'voice' => 3, 'voice_consent' => 3,
                'voice_duration' => 3, 'attachments' => 4,
            ];
            $firstField = (string) ($e->errors[0]['field'] ?? '');
            $step = $stepMap[$firstField] ?? (int) ($_POST['form_step'] ?? 0);
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep($step);
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
            Response::redirect(url('complaint/submit'));
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
            Response::redirect(url('complaint/submit'));
        }
        Session::set('last_submission', [
            'kind' => 'complaint',
            'reference' => $result['reference'],
            'secret' => $result['secret'],
            'id' => (int) $result['id'],
        ]);
        Response::redirect(url('complaint/success'));
    }

    /** Success panel: reference + one-time secret from the session flash. */
    public static function success(): void
    {
        $sub = Session::get('last_submission');
        if (!is_array($sub)) {
            Response::redirect(url('home'));
        }
        Session::forget('last_submission');
        View::render('citizen', 'complaint_success', [
            'routeKey' => 'complaint/success', 'space' => 'citizen',
            'pageTitle' => t('complaint.success.title'),
            'reference' => (string) $sub['reference'],
            'secret' => (string) $sub['secret'],
            'kind' => (string) $sub['kind'],
        ]);
    }

    /** Owner detail (C-10): requires login + ownership. */
    public static function detail(): void
    {
        Rbac::requireSpace('citizen');
        $id = (int) ($_GET['id'] ?? 0);
        $record = ComplaintService::findForCitizen($id, Rbac::userId());
        if ($record === null) {
            Session::flash(['type' => 'err', 'key' => 'val.not_owner']);
            Response::redirect(url('dashboard'));
        }
        View::render('citizen', 'complaint_detail', [
            'routeKey' => 'complaints/detail', 'space' => 'citizen',
            'pageTitle' => t('c.record') . ' ' . $record['reference'],
            'record' => $record,
            'thread' => ComplaintService::threadForCitizen($id),
            'history' => ComplaintService::history($id),
        ]);
    }

    public static function reply(): void
    {
        Rbac::requireSpace('citizen');
        Csrf::guard();
        $id = (int) ($_POST['complaint_id'] ?? 0);
        try {
            // W-05: pass the attachment entry, not the whole $_FILES array
            ComplaintService::citizenReply($id, Rbac::userId(), (string) ($_POST['reply'] ?? ''), $_FILES['attachments'] ?? []);
        } catch (ValidationException $e) {
            FormState::setErrors($e->errors);
            FormState::setOld($_POST);
            FormState::setStep((int) ($_POST['form_step'] ?? 0));
            Session::flash(['type' => 'err', 'key' => $e->errors[0]['key'] ?? 'val.required']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('complaints/detail') . '&id=' . $id);
    }

    public static function dashboard(): void
    {
        Rbac::requireSpace('citizen');
        $uid = Rbac::userId();
        View::render('citizen', 'dashboard', [
            'routeKey' => 'dashboard', 'space' => 'citizen',
            'pageTitle' => t('dash_c.my_records'),
            'records' => \App\Services\AccountService::citizenRecords($uid),
            'unread' => NotificationService::unreadCount($uid),
        ]);
    }
}
