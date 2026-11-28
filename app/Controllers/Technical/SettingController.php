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

/** SettingController — platform settings (T-03, PR-04, BR-14). */
final class SettingController
{
    public static function index(): void
    {
        Rbac::requireSpace('technical_admin');
        View::render('technical', 'settings', [
            'routeKey' => 'tech/settings', 'space' => 'technical',
            'pageTitle' => t('tech.settings.title'),
            'rows' => TechnicalService::settings(),
        ]);
    }

    public static function save(): void
    {
        Rbac::requireSpace('technical_admin');
        Csrf::guard();
        $values = $_POST['settings'] ?? [];
        $boolKeys = [];
        foreach (TechnicalService::settings() as $setting) {
            if ((string) $setting['value_type'] === 'bool') {
                $boolKeys[(string) $setting['setting_key']] = true;
            }
        }
        $failed = 0;
        $lastError = null;
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                if (!is_string($key) || !is_string($value)) {
                    continue;
                }
                // 'bool' settings accept exactly '0' or '1'; pass them through.
                if (isset($boolKeys[$key]) && !in_array($value, ['0', '1'], true)) {
                    $failed++;
                    $lastError = 'val.setting.invalid_value';
                    continue;
                }
                try {
                    TechnicalService::saveSetting($key, $value);
                } catch (AppException $e) {
                    $failed++;
                    $lastError = $e->langKey;
                }
            }
        }
        // W-27: report the real outcome, with a translatable key
        if ($failed > 0) {
            Session::flash(['type' => 'err',
                'key' => $lastError ?? 'val.setting.invalid_value']);
        } else {
            Session::flash(['type' => 'ok', 'key' => 'tech.settings.save']);
        }
        Response::redirect(url('tech/settings'));
    }
}
