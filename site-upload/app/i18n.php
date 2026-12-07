<?php
declare(strict_types=1);

$GLOBALS['__lang'] = 'en';
$GLOBALS['__strings'] = [];

function set_lang(string $lang): void
{
    if (!in_array($lang, LANGS, true)) {
        $lang = 'en';
    }
    $GLOBALS['__lang'] = $lang;
    $GLOBALS['__strings'] = require APP_DIR . '/lang/' . $lang . '.php';
}

function lang(): string
{
    return $GLOBALS['__lang'];
}

function is_rtl(?string $l = null): bool
{
    return in_array($l ?? lang(), RTL_LANGS, true);
}

/** Translate a UI string; a setting "text_{key}_{lang}" from the admin overrides the file */
function t(string $key, array $vars = []): string
{
    static $overrides = null;
    if ($overrides === null) {
        $overrides = [];
        try {
            foreach (all("SELECT skey, svalue FROM settings WHERE skey LIKE 'text\\_%'") as $r) {
                $overrides[$r['skey']] = $r['svalue'];
            }
        } catch (Throwable $e) {
        }
    }
    $o = $overrides['text_' . $key . '_' . lang()] ?? null;
    $s = ($o !== null && $o !== '') ? $o : ($GLOBALS['__strings'][$key] ?? $key);
    foreach ($vars as $k => $v) {
        $s = str_replace('{' . $k . '}', (string)$v, $s);
    }
    return $s;
}

/** Home URL for a language */
function lang_home(string $l): string
{
    return $l === 'en' ? url('/') : url('/' . $l . '/');
}

function lang_url(string $l, string $path = ''): string
{
    $path = ltrim($path, '/');
    return $l === 'en' ? url('/' . $path) : url('/' . $l . '/' . $path);
}

function lang_full_url(string $l, string $path = ''): string
{
    return full_url(($l === 'en' ? '' : $l . '/') . ltrim($path, '/'));
}

function lang_names(): array
{
    return ['en' => 'English', 'he' => 'עברית', 'ar' => 'العربية'];
}

function lang_short(): array
{
    return ['en' => 'EN', 'he' => 'עב', 'ar' => 'عر'];
}

/** The texts the admin can edit under "Site texts" */
function editable_text_keys(): array
{
    return [
        'hero_badge', 'hero_title_a', 'hero_title_highlight', 'hero_lead',
        'picks_kicker', 'picks_title', 'ages_title', 'ages_lead',
        'how_title', 'how_lead', 'follow_title', 'follow_lead', 'footer_disclosure',
        'meta_title', 'meta_description',
    ];
}
