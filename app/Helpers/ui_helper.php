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

