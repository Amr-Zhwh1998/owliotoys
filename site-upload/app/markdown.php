<?php
declare(strict_types=1);

/**
 * A small, safe Markdown subset for pages: ## headings, paragraphs, - lists,
 * **bold**, *italic* and [links](https://...). All other HTML is escaped.
 */
function md(string $src): string
{
    $lines = preg_split('/\r\n|\r|\n/', $src) ?: [];
    $html = '';
    $para = [];
    $list = [];
    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $html .= '<p>' . md_inline(implode(' ', $para)) . "</p>\n";
            $para = [];
        }
    };
    $flushList = function () use (&$list, &$html) {
        if ($list) {
            $html .= "<ul>\n" . implode('', array_map(fn($i) => '<li>' . md_inline($i) . "</li>\n", $list)) . "</ul>\n";
            $list = [];
        }
    };
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t === '') {
            $flushPara();
            $flushList();
            continue;
        }
        if (preg_match('/^(#{2,4})\s+(.*)$/', $t, $m)) {
            $flushPara();
            $flushList();
            $lvl = strlen($m[1]);
            $html .= "<h$lvl>" . md_inline($m[2]) . "</h$lvl>\n";
            continue;
        }
        if (preg_match('/^[-*]\s+(.*)$/', $t, $m)) {
            $flushPara();
            $list[] = $m[1];
            continue;
        }
        $flushList();
        $para[] = $t;
    }
    $flushPara();
    $flushList();
    return $html;
}

function md_inline(string $s): string
{
    $s = e($s);
    $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s) ?? $s;
    $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $s) ?? $s;
    $s = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|mailto:|\/)[^\s)]+)\)/u', function ($m) {
        $href = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        $ext = str_starts_with($href, 'http') ? ' rel="noopener" target="_blank"' : '';
        return '<a href="' . e($href) . '"' . $ext . '>' . $m[1] . '</a>';
    }, $s) ?? $s;
    return $s;
}
