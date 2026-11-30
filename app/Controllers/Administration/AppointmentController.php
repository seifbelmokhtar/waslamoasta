<?php
declare(strict_types=1);

namespace App\Controllers\Administration;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\FormState;
use App\Core\ValidationException;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Rbac;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\DocumentIssuingService;
use App\Services\NotificationService;
use App\Services\ReceptionService;

/** Reception and appointment management for the intake space (DIG-06). */
final class AppointmentController
{
    public static function index(): void
    {
        Rbac::requireSpace('administration');
        View::render('administration', 'appointments', [
            'routeKey' => 'admin/appointments', 'space' => 'administration',
            'pageTitle' => t('admin.appointments.title'),
            'requests' => Database::all(
                'SELECT r.*, u.full_name AS requester_name
                 FROM reception_requests r LEFT JOIN users u ON u.id=r.requester_user_id
                 ORDER BY CASE r.status WHEN \'SUBMITTED\' THEN 1 WHEN \'UNDER_REVIEW\' THEN 2 WHEN \'ACCEPTED\' THEN 3 WHEN \'PROPOSED_ALTERNATIVE\' THEN 4 WHEN \'CONFIRMED\' THEN 5 WHEN \'COMPLETED\' THEN 6 WHEN \'REJECTED\' THEN 7 WHEN \'CANCELLED\' THEN 8 ELSE 99 END, r.created_at DESC'
            ),
            'appointments' => Database::all(
                'SELECT a.*, r.reference AS request_ref, r.subject
                 FROM appointments a JOIN reception_requests r ON r.id=a.reception_request_id
                 ORDER BY a.scheduled_at ASC LIMIT 200'
            ),
            'slots' => Database::all('SELECT * FROM appointment_slots WHERE is_active=1 ORDER BY slot_at ASC LIMIT 200'),
        ]);
    }

    public static function action(): void
    {
        Rbac::requireSpace('administration');
        Csrf::guard();
        $action = (string) ($_POST['action'] ?? '');
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $actor = Rbac::userId();
        try {
            if ($action === 'create_slot') {
                $at = (string) ($_POST['slot_at'] ?? '');
                if (strtotime($at) <= time()) {
                    throw new ValidationException([['field' => 'slot_at', 'key' => 'val.date.past']], ['slot_at' => $at]);
                }
                $capacity = max(1, (int) ($_POST['capacity'] ?? 1));
                if ($capacity > 50) {
                    throw new ValidationException([['field' => 'capacity', 'key' => 'val.capacity.max']], ['capacity' => $_POST['capacity'] ?? '']);
                }
                $params = [date('Y-m-d H:i:s', strtotime($at)), (string) ($_POST['location'] ?? ''), $capacity, $actor];
                $upsert = Database::driver() === 'pgsql'
                    ? 'INSERT INTO appointment_slots (slot_at, location, capacity, created_by) VALUES (?,?,?,?)
                       ON CONFLICT (slot_at) DO UPDATE SET location=EXCLUDED.location, capacity=EXCLUDED.capacity, is_active=1'
                    : 'INSERT INTO appointment_slots (slot_at, location, capacity, created_by) VALUES (?,?,?,?)
                       ON DUPLICATE KEY UPDATE location=VALUES(location), capacity=VALUES(capacity), is_active=1';
                Database::run($upsert, $params);
                Logger::audit($actor, 'slot.create', 'appointment_slot', 0, ['at' => $at]);
            } elseif ($action === 'propose') {
                ReceptionService::propose($requestId, (int) $actor, (string) ($_POST['scheduled_at'] ?? ''), (string) ($_POST['location'] ?? '') ?: null);
            } elseif ($action === 'confirm') {
                self::confirmAppointment($requestId, $appointmentId, (int) $actor);
            } elseif ($action === 'reschedule') {
                self::reschedule($requestId, (int) $actor, (string) ($_POST['scheduled_at'] ?? ''), (string) ($_POST['location'] ?? '') ?: null);
            } elseif ($action === 'reject') {
                $note = trim((string) ($_POST['note'] ?? ''));
                if ($note === '') {
                    throw new AppException('val.reason.required');
                }
                Database::transaction(static function () use ($requestId, $actor, $note): void {
                    Database::run('UPDATE reception_requests SET status="REJECTED", decision_note=? WHERE id=?', [$note, $requestId]);
                    Database::run('UPDATE appointments SET status="CANCELLED" WHERE reception_request_id=? AND status IN ("PROPOSED","RESCHEDULED","CONFIRMED")', [$requestId]);
                    Database::run('INSERT INTO reception_request_status_history (reception_request_id, from_status, to_status, actor_user_id, note) SELECT id, status, "REJECTED", ?, ? FROM reception_requests WHERE id=?', [$actor, $note, $requestId]);
                });
                NotificationService::notifyRequester($requestId, 'appointment', ['state' => 'REJECTED']);
                Logger::audit($actor, 'reception.reject', 'reception_request', $requestId, []);
            } elseif ($action === 'cancel') {
                ReceptionService::cancel($requestId, (int) $actor, trim((string) ($_POST['note'] ?? '')));
            } elseif ($action === 'complete') {
                ReceptionService::complete($requestId, $appointmentId, (int) $actor);
            } else {
                throw new AppException('val.in');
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
        Response::redirect(url('admin/appointments'));
    }

    private static function reschedule(int $requestId, int $actor, string $scheduledAt, ?string $location): void
    {
        if ($requestId <= 0 || strtotime($scheduledAt) <= time()) {
            throw new ValidationException([['field' => 'scheduled_at', 'key' => 'val.date.past']], ['scheduled_at' => $scheduledAt]);
        }
        $req = Database::one('SELECT id,status FROM reception_requests WHERE id=?', [$requestId]);
        if ($req === null || !in_array($req['status'], ['CONFIRMED', 'SCHEDULED', 'PROPOSED_ALTERNATIVE'], true)) {
            throw new AppException('val.in');
        }
        $old = Database::one(
            'SELECT id,scheduled_at,status FROM appointments WHERE reception_request_id=? AND status IN ("CONFIRMED","PROPOSED","RESCHEDULED") ORDER BY id DESC LIMIT 1',
            [$requestId]
        );
        $oldId = (int) ($old['id'] ?? 0);
        $newAt = date('Y-m-d H:i:s', strtotime($scheduledAt));
        $double = (int) (Database::val('SELECT COUNT(*) FROM appointments WHERE scheduled_at=? AND status="CONFIRMED" AND id<>?', [$newAt, $oldId]) ?? 0);
        if ($double > 0) {
            throw new AppException('val.slot.unavailable');
        }
        $newId = Database::transaction(static function () use ($requestId, $actor, $newAt, $location, $oldId, $old): int {
            if ($oldId > 0) {
                Database::run('UPDATE appointments SET status="RESCHEDULED" WHERE id=?', [$oldId]);
                Database::run(
                    'INSERT INTO appointment_history (appointment_id, from_status, to_status, actor_user_id, note) VALUES (?,?,?,?,?)',
                    [$oldId, $old['status'], 'RESCHEDULED', $actor, 'rescheduled']
                );
            }
            Database::run(
                'INSERT INTO appointments (reception_request_id, scheduled_at, location, status, decided_by, reschedules_of_id)
                 VALUES (?,?,?,"CONFIRMED",?,?)',
                [$requestId, $newAt, $location, $actor, $oldId > 0 ? $oldId : null]
            );
            $id = Database::lastId();
            Database::run(
                'INSERT INTO appointment_history (appointment_id, from_status, to_status, actor_user_id, note) VALUES (?,?,?,?,?)',
                [$id, 'PROPOSED', 'CONFIRMED', $actor, 'rescheduled confirmation']
            );
            return $id;
        });
        if ($oldId > 0) {
            $oldDocs = Database::all('SELECT id,qr_token_id FROM issued_documents WHERE entity_type="appointment" AND entity_id=? AND revoked_at IS NULL', [$oldId]);
            foreach ($oldDocs as $d) {
                Database::run('UPDATE issued_documents SET revoked_at=NOW() WHERE id=?', [$d['id']]);
                if ($d['qr_token_id'] !== null) {
                    \App\Services\QrCodeService::revoke((int) $d['qr_token_id']);
                }
            }
        }
        try {
            \App\Services\DocumentIssuingService::generateAppointmentConfirmation($newId, $actor);
        } catch (\Throwable $e) {
            Logger::toFile('fatal', 'reschedule confirmation failed: ' . $e->getMessage());
        }
        NotificationService::notifyRequester($requestId, 'appointment', ['state' => 'RESCHEDULED', 'at' => $newAt]);
        Logger::audit($actor, 'appointment.reschedule', 'reception_request', $requestId, ['at' => $newAt]);
    }

    private static function confirmAppointment(int $requestId, int $appointmentId, int $actor, bool $rescheduled = false): void
    {
        if ($requestId <= 0 || $appointmentId <= 0) {
            throw new AppException('val.in');
        }
        $appt = Database::one('SELECT id, scheduled_at, status FROM appointments WHERE id=? AND reception_request_id=?', [$appointmentId, $requestId]);
        if ($appt === null || !in_array($appt['status'], ['PROPOSED', 'RESCHEDULED'], true)) {
            throw new AppException('val.in');
        }
        $at = (string) $appt['scheduled_at'];
        $double = (int) (Database::val(
            'SELECT COUNT(*) FROM appointments WHERE scheduled_at=? AND status="CONFIRMED" AND id<>?',
            [$at, $appointmentId]
        ) ?? 0);
        if ($double > 0) {
            throw new AppException('val.slot.unavailable');
        }
        ReceptionService::confirm($requestId, $appointmentId, $actor);
        Database::run(
            'INSERT INTO appointment_history (appointment_id, from_status, to_status, actor_user_id, note)
             VALUES (?,?,?,?,?)',
            [$appointmentId, $appt['status'], 'CONFIRMED', $actor, $rescheduled ? 'rescheduled' : null]
        );
        try {
            DocumentIssuingService::generateAppointmentConfirmation($appointmentId, $actor);
        } catch (\Throwable $e) {
            Logger::toFile('fatal', 'appointment document failed: ' . $e->getMessage());
        }
    }
}
