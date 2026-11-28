<?php
declare(strict_types=1);

namespace App\Controllers\Technical;

use App\Core\AppException;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Rbac;
use App\Core\Session;
use App\Core\View;
use App\Services\TechnicalService;

/** PermissionController — role-to-space mapping editor (T-02, ADR-0004, D4). */
final class PermissionController
{
    public static function index(): void
    {
        Rbac::requireSpace('technical_admin');
        View::render('technical', 'permissions', [
            'routeKey' => 'tech/permissions', 'space' => 'technical',
            'pageTitle' => t('tech.permissions.title'),
            'map' => TechnicalService::permissionMap(),
        ]);
    }

    public static function save(): void
    {
        Rbac::requireSpace('technical_admin');
        Csrf::guard();
        try {
            $current = [];
            foreach (TechnicalService::permissionMap() as $p) {
                $current[(string) $p['role']][(string) $p['space']] = ((int) $p['allowed'] === 1);
            }
            $selfLock = false;
            $citizenAdmin = false;
            $citizenSelfLock = false;
            foreach (['citizen', 'mediateur', 'technical_admin'] as $role) {
                foreach (['citizen', 'administration', 'mediateur', 'technical_admin'] as $space) {
                    $allowed = isset($_POST['map'][$role][$space])
                        && $_POST['map'][$role][$space] === '1';
                    // W-19: the acting technical admin cannot revoke their own
                    // last space (the lockout would be unresolvable from the UI)
                    if ($role === 'technical_admin' && $space === 'technical_admin'
                        && !$allowed && Rbac::role() === 'technical_admin') {
                        $selfLock = true;
                        continue;
                    }
                    // W-28: citizens must always keep their own space
                    if ($role === 'citizen' && $space === 'citizen'
                        && !$allowed && Rbac::role() === 'technical_admin') {
                        $citizenSelfLock = true;
                        continue;
                    }
                    // W-19: the citizen role can never gain an institutional space
                    if ($role === 'citizen' && $space !== 'citizen' && $allowed) {
                        $citizenAdmin = true;
                        continue;
                    }
                    // only write (and audit) rows whose value actually changed
                    if (($current[$role][$space] ?? false) === $allowed) {
                        continue;
                    }
                    TechnicalService::setPermission($role, $space, $allowed);
                }
            }
            if ($selfLock) {
                Session::flash(['type' => 'err', 'key' => 'val.permission.self_lock']);
            }
            if ($citizenAdmin) {
                Session::flash(['type' => 'err', 'key' => 'val.permission.citizen_admin']);
            }
            if ($citizenSelfLock) {
                Session::flash(['type' => 'err', 'key' => 'val.permission.citizen_self_lock']);
            }
            if (!$selfLock && !$citizenAdmin && !$citizenSelfLock) {
                Session::flash(['type' => 'ok', 'key' => 'c.save']);
            }
        } catch (AppException $e) {
            Session::flash(['type' => 'err', 'key' => $e->langKey]);
        }
        Response::redirect(url('tech/permissions'));
    }
}
