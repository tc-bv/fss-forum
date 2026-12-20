<?php

/**
 * 极简 Markdown 渲染器：不依赖扩展，先转义 HTML，再生成受限标签。
 * 支持标题、段落、换行、粗体/斜体/删除线、行内代码、代码块、
 * 有序/无序列表、引用、分隔线、链接、图片和简单表格。
 */
function md_url($url)
{
    $url = html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8');
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return e($url);
    }
    if ($url[0] === '/' && (!isset($url[1]) || $url[1] !== '/')) {
        return e($url);
    }
    return '';
}

function md_inline($text)
{
    $text = (string) $text;
    $codes = array();
    $text = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $key = "\x01MD" . count($codes) . "\x02";
        $codes[] = '<code>' . $m[1] . '</code>';
        return $key;
    }, $text);

    // 数学公式先占位，避免 _ * \ 等字符被 Markdown 规则改写。
    $maths = array();
    $text = preg_replace_callback('/(?<!\\\\)\$\$(.+?)(?<!\\\\)\$\$/s', function ($m) use (&$maths) {
        $key = "\x01MATH" . count($maths) . "\x02";
        $maths[] = '<span class="md-math md-math-block" data-tex="' . $m[1] . '">' . $m[1] . '</span>';
        return $key;
    }, $text);
    $text = preg_replace_callback('/(?<!\\\\)\$(?!\$)([^\n$]+?)(?<!\\\\)\$/', function ($m) use (&$maths) {
        $key = "\x01MATH" . count($maths) . "\x02";
        $maths[] = '<span class="md-math" data-tex="' . $m[1] . '">' . $m[1] . '</span>';
        return $key;
    }, $text);

    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
        $src = md_url($m[2]);
        if ($src === '') {
            return $m[1];
        }
        return '<img src="' . $src . '" alt="' . $m[1] . '" loading="lazy" referrerpolicy="no-referrer">';
    }, $text);

    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $href = md_url($m[2]);
        if ($href === '') {
            return $m[1];
        }
        return '<a href="' . $href . '" target="_blank" rel="noopener nofollow">' . $m[1] . '</a>';
    }, $text);

    $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
    $text = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $text);
    $text = preg_replace('/(?<!_)_([^_\n]+)_(?!_)/', '<em>$1</em>', $text);
    $text = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text);

    if ($maths) {
        foreach ($maths as $i => $html) {
            $text = str_replace("\x01MATH" . $i . "\x02", $html, $text);
        }
    }
    if ($codes) {
        foreach ($codes as $i => $html) {
            $text = str_replace("\x01MD" . $i . "\x02", $html, $text);
        }
    }
    return $text;
}

function md_is_block_start($line)
{
    $line = (string) $line;
    return preg_match('/^(#{1,6})\s+/', $line)
        || preg_match('/^```/', $line)
        || preg_match('/^>\s?/', $line)
        || preg_match('/^&gt;\s?/', $line)
        || preg_match('/^(\-|\*|\+)\s+/', $line)
        || preg_match('/^\d+\.\s+/', $line)
        || preg_match('/^(\-{3,}|\*{3,})\s*$/', $line)
        || strpos($line, '|') !== false;
}

function md_render($markdown)
{
    $markdown = str_replace(array("\r\n", "\r"), "\n", (string) $markdown);
    $markdown = e($markdown);
    $lines = explode("\n", $markdown);
    $out = array();
    $i = 0;
    $n = count($lines);

    while ($i < $n) {
        $line = $lines[$i];
        if (trim($line) === '') {
            $i++;
            continue;
        }

        if (preg_match('/^```\s*([A-Za-z0-9_+-]*)\s*$/', $line, $m)) {
            $lang = $m[1];
            $i++;
            $buf = array();
            while ($i < $n && !preg_match('/^```\s*$/', $lines[$i])) {
                $buf[] = $lines[$i];
                $i++;
            }
            if ($i < $n) {
                $i++;
            }
            $out[] = '<pre class="md-code"' . ($lang !== '' ? ' data-lang="' . e($lang) . '"' : '') . '><code>'
                . implode("\n", $buf) . '</code></pre>';
            continue;
        }

        if (preg_match('/^\$\$\s*$/', $line)) {
            $i++;
            $buf = array();
            while ($i < $n && !preg_match('/^\$\$\s*$/', $lines[$i])) {
                $buf[] = $lines[$i];
                $i++;
            }
            if ($i < $n) {
                $i++;
            }
            $tex = implode("\n", $buf);
            $out[] = '<div class="md-math md-math-block" data-tex="' . $tex . '">' . $tex . '</div>';
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.+)$/', $line, $m)) {
            $level = strlen($m[1]);
            $out[] = '<h' . $level . '>' . md_inline($m[2]) . '</h' . $level . '>';
            $i++;
            continue;
        }

        if (preg_match('/^(\-{3,}|\*{3,})\s*$/', $line)) {
            $out[] = '<hr>';
            $i++;
            continue;
        }

        if (preg_match('/^(?:>|&gt;)\s?(.*)$/', $line, $m)) {
            $buf = array();
            while ($i < $n && preg_match('/^(?:>|&gt;)\s?(.*)$/', $lines[$i], $mm)) {
                $buf[] = $mm[1];
                $i++;
            }
            $out[] = '<blockquote>' . md_render(implode("\n", $buf)) . '</blockquote>';
            continue;
        }

        if (preg_match('/^(\-|\*|\+)\s+/', $line)) {
            $buf = array();
            while ($i < $n && preg_match('/^(\-|\*|\+)\s+(.+)$/', $lines[$i], $m)) {
                $buf[] = '<li>' . md_inline($m[2]) . '</li>';
                $i++;
            }
            $out[] = '<ul>' . implode('', $buf) . '</ul>';
            continue;
        }

        if (preg_match('/^\d+\.\s+/', $line)) {
            $buf = array();
            while ($i < $n && preg_match('/^\d+\.\s+(.+)$/', $lines[$i], $m)) {
                $buf[] = '<li>' . md_inline($m[1]) . '</li>';
                $i++;
            }
            $out[] = '<ol>' . implode('', $buf) . '</ol>';
            continue;
        }

        if (strpos($line, '|') !== false && $i + 1 < $n
            && preg_match('/^\s*\|?\s*:?-{2,}/', $lines[$i + 1])) {
            $head = array();
            foreach (explode('|', trim($line, " \t|")) as $cell) {
                $head[] = '<th>' . md_inline(trim($cell)) . '</th>';
            }
            $i += 2;
            $body = array();
            while ($i < $n && strpos($lines[$i], '|') !== false && trim($lines[$i]) !== '') {
                $cells = array();
                foreach (explode('|', trim($lines[$i], " \t|")) as $cell) {
                    $cells[] = '<td>' . md_inline(trim($cell)) . '</td>';
                }
                $body[] = '<tr>' . implode('', $cells) . '</tr>';
                $i++;
            }
            $out[] = '<div class="md-table-wrap"><table class="md-table"><thead><tr>'
                . implode('', $head) . '</tr></thead><tbody>' . implode('', $body) . '</tbody></table></div>';
            continue;
        }

        $buf = array();
        while ($i < $n && trim($lines[$i]) !== '' && !md_is_block_start($lines[$i])) {
            $buf[] = md_inline($lines[$i]);
            $i++;
        }
        $out[] = '<p>' . implode('<br>', $buf) . '</p>';
    }

    return implode("\n", $out);
}

function md_plain($markdown, $limit = 180)
{
    $s = (string) $markdown;
    $s = preg_replace('/```.*?```/s', ' ', $s);
    $s = preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', $s);
    $s = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $s);
    $s = preg_replace('/\$\$.*?\$\$/s', ' ', $s);
    $s = preg_replace('/\$(?!\$)([^$\n]+?)\$/', ' $1 ', $s);
    $s = preg_replace('/[#>*_`~\-]+/', ' ', $s);
    $s = preg_replace('/\s+/u', ' ', trim($s));
    if (function_exists('mb_strlen') && mb_strlen($s, 'UTF-8') > $limit) {
        $s = mb_substr($s, 0, $limit, 'UTF-8') . '…';
    } elseif (strlen($s) > $limit * 3) {
        $s = substr($s, 0, $limit * 3) . '…';
    }
    return $s;
}
