<?php
declare(strict_types=1);

function icon(string $name, int $size = 18, string $extra = ''): string
{
    $paths = [
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'external' => '<path d="M7 17L17 7M9 7h8v8"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'star' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
        'tiktok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.8 2.4 4.6 5 5"/>',
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/>',
        'youtube' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="M10 9.5v5l4.5-2.5z"/>',
        'pinterest' => '<circle cx="12" cy="12" r="9"/><path d="M10.5 20l1.8-7.5M12.3 12.5c-.6-2.4.9-4.5 2.9-4.5 1.6 0 2.6 1.2 2.6 2.8 0 2.4-1.4 4.4-3.3 4.4-1 0-1.7-.8-1.5-1.8"/>',
        'facebook' => '<path d="M14 21v-8h3l.5-3.5H14V7.8c0-1 .3-1.8 1.8-1.8h1.8V3a24 24 0 0 0-2.6-.1C12.4 2.9 10.6 4.5 10.6 7.4v2.1H7.7V13h2.9v8"/>',
    ];
    $p = $paths[$name] ?? '';
    $fill = $name === 'star' ? 'currentColor' : 'none';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" ' . $extra . '>' . $p . '</svg>';
}
