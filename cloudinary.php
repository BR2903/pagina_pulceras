<?php
function cloudinary_configurado() {
    return (bool) getenv('CLOUDINARY_URL');
}

// Sube un archivo a Cloudinary usando su API de subida firmada (sin necesitar el SDK oficial).
// Devuelve la URL segura de la imagen subida, o false si falla.
function subir_a_cloudinary($ruta_archivo_temporal) {
    $cloudinary_url = getenv('CLOUDINARY_URL');
    if (!$cloudinary_url) {
        return null; // No configurado: el llamador debe usar almacenamiento local
    }

    $partes = parse_url($cloudinary_url);
    $api_key = $partes['user'] ?? '';
    $api_secret = $partes['pass'] ?? '';
    $cloud_name = $partes['host'] ?? '';

    if (!$api_key || !$api_secret || !$cloud_name) {
        error_log('CLOUDINARY_URL mal formada.');
        return false;
    }

    $timestamp = time();
    $firma = sha1("timestamp=$timestamp" . $api_secret);

    $ch = curl_init("https://api.cloudinary.com/v1_1/$cloud_name/image/upload");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'file'      => new CURLFile($ruta_archivo_temporal),
        'api_key'   => $api_key,
        'timestamp' => $timestamp,
        'signature' => $firma,
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $respuesta = curl_exec($ch);
    $error_curl = curl_error($ch);

    if ($respuesta === false) {
        error_log('Error subiendo a Cloudinary: ' . $error_curl);
        return false;
    }

    $datos = json_decode($respuesta, true);
    if (!empty($datos['secure_url'])) {
        return $datos['secure_url'];
    }

    error_log('Respuesta inesperada de Cloudinary: ' . $respuesta);
    return false;
}
