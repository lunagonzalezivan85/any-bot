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


if (! function_exists('ui_help')) {
    /**
     * Ayuda del botón "?" para una ruta (Config\Help). Los números de la ruta se tratan como "*"; si no hay
     * entrada exacta se prueba la sección ("prospects/edit/*" → "prospects/edit" → "prospects").
     *
     * @return array{titulo: string, para_que: string, pasos: list<string>, consejo?: string}|null
     */
    function ui_help(string $path): ?array
    {
        $screens  = config('Help')->screens;
        $segments = array_map(
            static fn (string $s): string => ctype_digit($s) ? '*' : $s,
            array_values(array_filter(explode('/', trim($path, '/')), 'strlen'))
        );

        for ($n = count($segments); $n > 0; $n--) {
            $key = implode('/', array_slice($segments, 0, $n));
            if (isset($screens[$key])) {
                return $screens[$key];
            }
        }

        return null;
    }
}
