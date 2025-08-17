<?php

function html_alert(array|string $message, string $type = 'default')
{

    if (is_array($message)) {
        $type = $message['type'] ?? $message['status'] ?? $message[1] ?? $type;
        $message = $message['message'] ?? $message[0] ?? null;
    }


    $type = strtolower($type);

    $colors = [
        // type => [bg, border, text]
        'info'    => ['#d9edf7', '#bce8f1', '#31708f'],
        'success' => ['#dff0d8', '#d6e9c6', '#3c763d'],
        'warning' => ['#fcf8e3', '#faebcc', '#8a6d3b'],
        'error'   => ['#f2dede', '#ebccd1', '#a94442'], // corrigido bg para error
    ];

    $bg  = $colors[$type][0] ?? '#e2e3e5';
    $bd  = $colors[$type][1] ?? '#d6d8db';
    $txt = $colors[$type][2] ?? '#383d41';

    // ID único para fechar via checkbox + CSS
    $id = 'al_' . bin2hex(random_bytes(5));

    return <<<HTML
    <div id="{$id}" style="background:{$bg};border:1px solid {$bd};color:{$txt};padding:10px 35px 10px 10px;border-radius:4px;position:relative;margin:5px 0;">
    {$message}
    <span style="position:absolute;top:5px;right:10px;cursor:pointer;font-weight:bold;padding:5px" onclick="document.getElementById('{$id}').style.display='none';">&times;</span>
    </div>
    HTML;
}

function html_alert_flash(?array $message)
{
    if ($message !== null) {
        $type = $message['type'] ?? $message['status'] ?? $message[1] ?? null;
        $message = $message['message'] ?? $message[0] ?? null;
        if ($type && $message) {
            return html_alert($message, $type);
        }
    }
    return '';
}


function html_toast(string $message, $type = 'info', $position = 'top right', $duration = 3000)
{
    if (empty($message)) return;
    $type = strtolower($type);

    [$py, $px] = explode(' ', $position, 2) + ['top', 'center'];
    $center = $px == 'center' ? "right: 50%; transform: translateX(50%);" : '';

    $colors = [
        'info'    => ['#31708f', '#d9edf7'],
        'success' => ['#3c763d', '#dff0d8'],
        'warning' => ['#8a6d3b', '#fcf8e3'],
        'error'   => ['#a94442', '#f2dede'],
    ];

    $fg  = $colors[$type][0] ?? '#31708f';
    $bg  = $colors[$type][1] ?? '#d9edf7';

    // ID único para o toast
    $id = 'toast_' . bin2hex(random_bytes(5));

    return <<<HTML
    <div id="{$id}" style="
        position: fixed;
        {$py}: 20px;
        {$px}: 20px;
        {$center}
        background: {$bg};
        color: {$fg};
        border: 1px solid {$fg};
        padding: 10px 15px;
        border-radius: 5px;
        min-width: 200px;
        max-width: 400px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        z-index: 9999;
    " class="">
        {$message}
    </div>
    <script>
    setTimeout(function(){
        var t = document.getElementById('{$id}');
        if(t) t.remove();
    }, {$duration});
    </script>
    HTML;
}


function html_modal($id, $title, $content, $width = 400)
{
    return <<<HTML
<!-- Modal -->
<div id="{$id}" style="
    display:none;
    position:fixed;
    top:0; left:0;
    width:100%; height:100%;
    background:rgba(0,0,0,0.5);
    z-index:9999;
    overflow:auto;
">
    <div style="
        background:#fff;
        margin:10% auto;
        padding:20px;
        border-radius:8px;
        width:{$width}px;
        max-width:90%;
        position:relative;
    ">
        <h2>{$title}</h2>
        <div>{$content}</div>
        <span style="
            position:absolute;
            top:10px; right:15px;
            cursor:pointer;
            font-weight:bold;
            font-size:18px;
        " onclick="document.getElementById('{$id}').style.display='none';">&times;</span>
    </div>
</div>
HTML;
}

// Modal atual em buffer
$__modal_id = null;

// Inicia captura do conteúdo do modal
function modal_open($title, $width = 400)
{
    global $__modal_id;
    $__modal_id ??= 'modal_' . bin2hex(random_bytes(5));
    echo <<<HTML
<!-- Modal wrapper -->
<div id="{$__modal_id}" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;overflow:auto;">
    <div style="background:#fff;margin:10% auto;padding:20px;border-radius:8px;width:{$width}px;max-width:90%;position:relative;">
        <h2>{$title}</h2>
HTML;
    ob_start(); // inicia captura do conteúdo
}

// Fecha captura e imprime botão + conteúdo do modal
function modal_close()
{
    global $__modal_id;
    if (!$__modal_id) return;
    $content = ob_get_clean(); // captura conteúdo do modal

    echo $content;

    // Fecha botão
    echo <<<HTML
        <span style="position:absolute;top:10px;right:15px;cursor:pointer;font-weight:bold;font-size:18px;" onclick="document.getElementById('{$__modal_id}').style.display='none';">&times;</span>
    </div>
</div>
HTML;
    $__modal_id = null;
}


/**
 * This must be called before modal_open() and modal_close()
 */
function modal_button($text, $class = '')
{
    global $__modal_id;
    $__modal_id ??= 'modal_' . bin2hex(random_bytes(5));
    return "<button class=\"$class\" onclick=\"document.getElementById('{$__modal_id}').style.display='block';\">{$text}</button>";
}
