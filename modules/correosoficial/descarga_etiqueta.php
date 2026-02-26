<?php

// Validar parámetro
if (empty($_GET['filename'])) {
    http_response_code(400);
    exit('Missing filename parameter.');
}

// Sanitizar nombre
$filename = basename($_GET['filename'], '.pdf');
$filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename) . '.pdf';

// Ruta segura
$filepath = __DIR__ . '/pdftmp/' . $filename;

// Verificar existencia
if (!file_exists($filepath) || !is_file($filepath)) {
    http_response_code(404);
    exit('File not found.');
}

// Limpiar buffers antes de enviar cabeceras
if (ob_get_length()) {
    ob_end_clean();
}

// Enviar PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filepath));
readfile($filepath);
exit;
