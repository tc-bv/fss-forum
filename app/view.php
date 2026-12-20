<?php

function icon($name, $size = 18, $class = '')
{
    static $paths = null;
    if ($paths === null) {
        $paths = array(
            'cloud' => '<path d="M7 18h10a4 4 0 0 0 .6-7.96A5.5 5.5 0 0 0 6.9 9.2 4.4 4.4 0 0 0 7 18Z"/>',
            'folder' => '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H9l2 2.5h7.5A2.5 2.5 0 0 1 21 10v7a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17Z"/>',
            'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m21 16-4.5-4.5L7 20"/>',
            'text' => '<path d="M6 4h9l4 4v12H6Z"/><path d="M9 11h6M9 15h6"/>',
            'archive' => '<rect x="3" y="4" width="18" height="5" rx="1.5"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9"/><path d="M10 13h4"/>',
            'upload' => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 20h16"/>',
            'download' => '<path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M4 20h16"/>',
            'link' => '<path d="M10 13a4 4 0 0 0 5.7 0l2.3-2.3a4 4 0 0 0-5.7-5.7L11 6.3"/><path d="M14 11a4 4 0 0 0-5.7 0L6 13.3a4 4 0 0 0 5.7 5.7l1.3-1.3"/>',
            'edit' => '<path d="M4 20h4l10-10a2.8 2.8 0 0 0-4-4L4 16Z"/>',
            'trash' => '<path d="M4 7h16"/><path d="M9 7V5h6v2"/><path d="M6 7l1 13h10l1-13"/>',
            'restore' => '<path d="M4 12a8 8 0 1 0 3-6.2"/><path d="M4 4v5h5"/>',
            'settings' => '<circle cx="12" cy="12" r="3.2"/><path d="M12 3v2.2M12 18.8V21M3 12h2.2M18.8 12H21M5.6 5.6l1.6 1.6M16.8 16.8l1.6 1.6M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6"/>',
            'shield' => '<path d="M12 3 5 6v6c0 4.5 3 7.4 7 9 4-1.6 7-4.5 7-9V6Z"/>',
            'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.2 2.7-5.2 6-5.2s6 2 6 5.2"/><path d="M16 5.2A3.2 3.2 0 0 1 16 11"/><path d="M18 14.8c2 .7 3 2.4 3 4.6"/>',
            'search' => '<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>',
            'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
            'logout' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h9"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'chevron' => '<path d="m9 6 6 6-6 6"/>',
            'home' => '<path d="m4 11 8-7 8 7"/><path d="M6 10v9h12v-9"/>',
            'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
            'alert' => '<path d="M12 4 3 20h18Z"/><path d="M12 10v4M12 17h.01"/>',
            'check' => '<path d="m5 13 4.5 4.5L19 7"/>',
            'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
            'moon' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8.2 8.2 0 1 0 10.5 10.5Z"/>',
            'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M19 5l-1.5 1.5M6.5 17.5 5 19"/>',
            'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
            'key' => '<circle cx="8" cy="12" r="4"/><path d="M12 12h9v4h-2v-4"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
            'user' => '<circle cx="12" cy="8.5" r="4"/><path d="M4.5 20c0-4 3.4-6.2 7.5-6.2S19.5 16 19.5 20"/>',
            'database' => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6"/><path d="M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6"/>',
            'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
            'grid' => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
            'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'arrow-left' => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
            'star' => '<path d="m12 3.5 2.7 5.5 6 .9-4.3 4.2 1 6-5.4-2.8L6.6 20l1-6-4.3-4.2 6-.9Z"/>',
            'share' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.2 10.8 7.6-4.4M8.2 13.2l7.6 4.4"/>',
            'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5Z"/><path d="M4 5.5v16"/><path d="M8 7h8M8 11h6"/>',
            'feather' => '<path d="M20 4c-4 0-8 2-10.5 4.5S5 15 5 19"/><path d="M5 19c2-4 4.5-7 8-9"/><path d="M9 15h6"/>',
            'heart' => '<path d="M12 20S4 15.5 4 9.7A4.2 4.2 0 0 1 12 7a4.2 4.2 0 0 1 8 2.7C20 15.5 12 20 12 20Z"/>',
            'comment' => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H9l-5 4Z"/>',
            'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 19a2 2 0 0 0 4 0"/>',
            'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.2 2.2 3.3 5 3.3 8.5S14.2 18.3 12 20.5C9.8 18.3 8.7 15.5 8.7 12S9.8 5.7 12 3.5Z"/>',
            'tag' => '<path d="m4 12 8-8h7v7l-8 8Z"/><circle cx="16" cy="8" r="1.2"/>',
            'reply' => '<path d="M9 7 4 12l5 5"/><path d="M4 12h10a6 6 0 0 1 6 6v1"/>',
            'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M15 9V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h3"/>',
            'send' => '<path d="m4 12 16-8-5 16-3-6Z"/><path d="m12 14 8-10"/>',
            'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
            'trophy' => '<path d="M8 4h8v5a4 4 0 0 1-8 0Z"/><path d="M8 5H5v2a3 3 0 0 0 3 3M16 5h3v2a3 3 0 0 1-3 3"/><path d="M12 13v4M8 20h8M10 17h4v3h-4z"/>',
            'code' => '<path d="m8 8-4 4 4 4M16 8l4 4-4 4"/><path d="m13 5-2 14"/>',
            'target' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1"/>',
            'terminal' => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="m7 9 3 3-3 3M13 15h4"/>',
            'flag' => '<path d="M5 21V4"/><path d="M5 5h11l-2 4 2 4H5"/>',
        );
    }
    if (!isset($paths[$name])) {
        $name = 'file';
    }
    $size = (int) $size;
    return '<svg class="ico ' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none"'
        . ' stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $paths[$name] . '</svg>';
}

function kind_icon($kind)
{
    $map = array('image' => 'image', 'text' => 'text', 'archive' => 'archive', 'video' => 'file', 'audio' => 'file', 'pdf' => 'text', 'file' => 'file');
    return isset($map[$kind]) ? $map[$kind] : 'file';
}

function render_view($tpl, $vars = array(), $layout = 'app')
{
    $vars['ND_UI'] = ui_theme();
    if ($tpl === 'error' && isset($vars['code']) && (int) $vars['code'] >= 400) {
        http_response_code((int) $vars['code']);
    }
    extract($vars, EXTR_SKIP);
    ob_start();
    include ND_ROOT . '/views/' . $tpl . '.php';
    $content = ob_get_clean();
    if ($layout === 'none') {
        echo $content;
        return;
    }
    $header = $layout === 'guest' ? 'guest_header' : 'header';
    $footer = $layout === 'guest' ? 'guest_footer' : 'footer';
    include ND_ROOT . '/views/' . $header . '.php';
    echo $content;
    include ND_ROOT . '/views/' . $footer . '.php';
}
