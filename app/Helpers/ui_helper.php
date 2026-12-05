<?php

if (! function_exists('ui_stage_color')) {
    function ui_stage_color(string $etapa): string
    {
        return match ($etapa) {
            'Nuevo'       => 'secondary',
            'Contactado'  => 'info',
            'Interesado'  => 'primary',
            'Negociacion' => 'warning',
            'Ganado'      => 'success',
            'Perdido'     => 'danger',
            default       => 'secondary',
        };
    }
}

if (! function_exists('ui_badge')) {
    function ui_badge(string $text, string $color = 'primary'): string
    {
        $c = esc($color, 'attr');
        return '<span class="badge bg-' . $c . '-subtle text-' . $c . '">' . esc($text) . '</span>';
    }
}

if (! function_exists('ui_url')) {
    /**
     * SEC-3: href seguro para URLs que vienen de afuera (scraping, CSV). esc() no basta: "javascript:alert(1)"
     * sobrevive al escapado HTML y se ejecuta al hacer clic. Solo http(s); lo demás → "#".
     */
    function ui_url(?string $url): string
    {
        $url = trim((string) $url);

        return preg_match('#^https?://#i', $url) ? esc($url) : '#';
    }
}

if (! function_exists('ui_date')) {
    function ui_date(?string $utcDate, string $format = 'd/m/Y H:i'): string
    {
        if (! $utcDate) {
            return '—';
        }
        try {
            $dt = new DateTimeImmutable($utcDate, new DateTimeZone('UTC'));
            return esc($dt->format($format));
        } catch (Throwable) {
            return esc($utcDate);
        }
    }
}

