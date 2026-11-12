<?php
declare(strict_types=1);

namespace PypServer;

/** Minimal PHP template renderer with automatic layout. */
final class View
{
    public static function e(mixed $v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function render(string $template, array $vars = [], int $status = 200, bool $layout = true): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        Http::securityHeaders();
        $content = self::capture($template, $vars);
        echo $layout ? self::capture('layout', $vars + ['content' => $content]) : $content;
    }

    private static function capture(string $template, array $vars): string
    {
        $file = dirname(__DIR__) . '/templates/' . $template . '.php';
        $e = [self::class, 'e'];
        $csrf = static fn(): string => '<input type="hidden" name="_csrf" value="' . self::e(Http::csrfToken()) . '">';
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } finally {
            $out = (string)ob_get_clean();
        }
        return $out;
    }

    /** Human friendly relative date for UTC ISO timestamps. */
    public static function ago(?string $iso): string
    {
        if ($iso === null || $iso === '') {
            return '-';
        }
        $t = strtotime($iso);
        if ($t === false) {
            return self::e($iso);
        }
        $d = time() - $t;
        $abs = abs($d);
        $unit = $abs < 60 ? [$abs, 's'] : ($abs < 3600 ? [intdiv($abs, 60), 'min'] : ($abs < 86400 ? [intdiv($abs, 3600), 'h'] : [intdiv($abs, 86400), 'd']));
        $label = $d >= 0 ? "{$unit[0]} {$unit[1]} ago" : "in {$unit[0]} {$unit[1]}";
        return '<time datetime="' . self::e($iso) . '" title="' . self::e(gmdate('Y-m-d H:i', $t)) . ' UTC">' . $label . '</time>';
    }
}
