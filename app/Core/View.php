<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View — minimal template engine for the Phase 3 skeletons.
 * Layouts live in app/Views/layouts, partials in app/Views/partials,
 * pages in app/Views/<space>/<page>.php. All output escaping goes through
 * Core\e() (SEC-04); views never touch superglobals.
 */
final class View
{
    /**
     * Render a page inside a layout.
     *
     * @param array<string,mixed> $data
     */
    public static function render(string $space, string $page, array $data = []): void
    {
        $layout = ($space === 'citizen') ? 'base_public' : 'base_space';
        extract($data, EXTR_SKIP);
        $__page = dirname(__DIR__) . '/Views/' . $space . '/' . $page . '.php';
        require dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
    }

    /** @param array<string,mixed> $data */
    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/Views/partials/' . $name . '.php';
    }
}
