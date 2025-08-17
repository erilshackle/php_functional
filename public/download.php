<?php
require_once __DIR__ . "/../core/autoload.php";

$file = $_GET['file'] ?? '';
$token = $_GET['token'] ?? '';
$force = isset($_GET['download']) && $_GET['download'] === '1';

// Segurança: previne path traversal
$file = ltrim( $file, '/');
$path = uploaded_path($file, true);
$privateDir = Config::load('uploads')['private']['dir'] ?? DIR_STORAGE . '/private';

if (!$file || !$path || !str_starts_with(realpath($path), realpath($privateDir))) {
    http_response_code(400);
    exit('Arquivo inválido.');
}

// Valida token
if (!$token || !uploaded_file_token($file, $token)) {
    http_response_code(403);
    exit('Acesso negado.');
}

// Mime type e nome do arquivo
$mime = mime_content_type($path) ?: 'application/octet-stream';
$name = basename($path);

// Headers
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('Pragma: private');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
header('Content-Transfer-Encoding: binary');
header('Content-Disposition: ' . ($force ? 'attachment' : 'inline') . '; filename="' . $name . '"');

// Envia arquivo
readfile($path);
exit;
