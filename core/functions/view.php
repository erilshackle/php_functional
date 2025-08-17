<?php

function viewErrorPage($code, $message = null)
{
    $message = $message ?? 'Ops! Algo deu errado.';
    $code ??= 400;
    $code = $code >= 100 && $code < 600 ? $code : 400;
    http_response_code($code);
    return <<<HTML
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8" />
        <title>Erro $code</title>
        <style>
        html,body{margin:0;padding:20px 15px 0;height:100%;background:#fff;color:#000;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen,Ubuntu,Cantarell,'Open Sans','Helvetica Neue',sans-serif;display:flex;justify-content:center;align-items:flex-start;text-align:center;line-height:1.4}
        body{padding-top:3rem}.error-header{display:flex;justify-content:center;align-items:baseline;gap:.7rem;user-select:none;max-width:90vw;flex-wrap:wrap}.error-code{font-weight:800;font-size:clamp(3rem,8vw,6rem);line-height:1;letter-spacing:.05em;color:#000}
        .separator{font-weight:100;font-size:clamp(2rem,5vw,3.5rem);color:#222;user-select:none;margin-bottom:.2em}.error-message{font-weight:400;font-size:clamp(1.25rem,2.5vw,1.75rem);max-width:40rem;color:#111}@media(max-width:480px){.error-header{flex-direction:column;gap:.3rem}
        .separator{display:none}.error-message{max-width:90vw}}</style>
    </head>
    <body>
        <div class="error-header" role="alert" aria-live="assertive">
            <div class="error-code" aria-label="Código do erro">$code</div>
            <div class="separator" aria-hidden="true">|</div>
            <div class="error-message" aria-label="Mensagem do erro">$message</div>
        </div>
    </body>
    </html>
    HTML;
}
