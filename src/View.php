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

    /** Inline SVG icons (stroke style, 24px grid). */
    public static function icon(string $name, int $size = 18): string
    {
        $paths = [
            'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
            'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.8-8.8"/><path d="m16 7 3 3"/><path d="m14 9 2 2"/>',
            'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
            'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
            'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'unlock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/>',
            'download' => '<path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/>',
            'arrow-left' => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
            'check' => '<path d="m5 12 5 5L20 7"/>',
            'alert' => '<path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4M12 17v.5"/>',
            'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
            'folder' => '<path d="M3 6a1 1 0 0 1 1-1h5l2 2h9a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6Z"/>',
            'tag' => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
            'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',
            'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.5"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
            'log' => '<path d="M5 4h14v16H5z"/><path d="M9 9h6M9 13h6M9 17h3"/>',
            'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        ];
        return '<svg class="i" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . ($paths[$name] ?? '') . '</svg>';
    }

    /** Primer-style outlined label. $tone: green|amber|red|gray|blue */
    public static function label(string $text, string $tone = 'gray', string $extra = ''): string
    {
        return '<span class="Label Label--' . self::e($tone) . ($extra !== '' ? ' ' . self::e($extra) : '') . '">' . self::e($text) . '</span>';
    }

    /** Status label (kept under the old name for templates). */
    public static function pill(string $state, ?string $label = null): string
    {
        $tone = ['active' => 'green', 'ok' => 'green', 'expired' => 'amber', 'not_authorized' => 'amber', 'soon' => 'amber',
            'revoked' => 'red', 'invalid' => 'red', 'unknown_project' => 'red', 'bad_request' => 'red', 'ended' => 'gray'][$state] ?? 'gray';
        return self::label($label ?? ucfirst(str_replace('_', ' ', $state)), $tone);
    }

    /** Cache-busted URL for a file in public/assets. */
    public static function asset(string $path): string
    {
        $file = dirname(__DIR__) . '/public/assets/' . $path;
        $v = is_file($file) ? (int)filemtime($file) : 0;
        return '/assets/' . $path . '?v=' . $v;
    }

    /** "31 Mar 2027" for an ISO date, or $empty. */
    public static function date(?string $iso, string $empty = '-'): string
    {
        $t = $iso ? strtotime($iso) : false;
        return $t === false ? $empty : gmdate('j M Y', $t);
    }

    /** active | soon (within 30 days) | ended | none */
    public static function period(?string $iso): string
    {
        $t = $iso ? strtotime($iso) : false;
        if ($t === false) {
            return 'none';
        }
        return $t < time() ? 'ended' : ($t < time() + 30 * 86400 ? 'soon' : 'active');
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
