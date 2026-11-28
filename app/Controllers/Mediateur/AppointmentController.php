<?php
declare(strict_types=1);

namespace App\Controllers\Mediateur;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\View;
use App\Services\MediateurService;
use App\Services\ReceptionService;

/** AppointmentController — appointment decisions (M-06, BR-11). */
final class AppointmentController
{
    public static function list(): void
    {
        Rbac::requireSpace('mediateur');
        View::render('mediateur', 'appointments', [
            'routeKey' => 'med/appointments', 'space' => 'mediateur',
            'pageTitle' => t('med.appointments.title'),
            'rows' => MediateurService::appointmentList(),
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('mediateur');
        Csrf::guard();
        $id = (int) ($_POST['request_id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $actor = Rbac::userId();
        try {
            switch ($action) {
                case 'propose': ReceptionService::propose($id, $actor, (string) ($_POST['scheduled_at'] ?? ''), (string) ($_POST['location'] ?? '')); break;
                case 'confirm':
                    ReceptionService::confirm($id, $appointmentId, $actor);
                    try { \App\Services\DocumentIssuingService::generateAppointmentConfirmation($appointmentId, $actor); }
                    catch (\Throwable $e) { \App\Core\Logger::toFile('fatal', 'appointment confirmation failed: ' . $e->getMessage()); }
                    break;
                case 'complete': ReceptionService::complete($id, $appointmentId, $actor); break;
                case 'cancel': ReceptionService::cancel($id, $actor, (string) ($_POST['note'] ?? '')); break;
                default: throw new AppException('val.in');
            }
            Session::flash(['type' => 'ok', 'key' => 'c.save']);
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('med/appointments'));
    }
}
