<?php
// Ayuda a que las plantillas muestren imágenes sin importar si están guardadas
// como archivo local (img/nombre.jpg) o como URL remota (subida a Cloudinary).

function es_imagen_remota($valor) {
    return $valor && (str_starts_with($valor, 'http://') || str_starts_with($valor, 'https://'));
}

// $ruta_base_fs: ruta de filesystem hacia la carpeta img/, ej. __DIR__.'/img/' o __DIR__.'/../img/'
function existe_imagen($valor, $ruta_base_fs) {
    if (!$valor) {
        return false;
    }
    if (es_imagen_remota($valor)) {
        return true; // confiamos en Cloudinary como fuente de verdad
    }
    return file_exists($ruta_base_fs . $valor);
}

// $prefijo_relativo: prefijo web hacia la carpeta img/, ej. 'img/' o '../img/'
function url_imagen($valor, $prefijo_relativo = 'img/') {
    if (es_imagen_remota($valor)) {
        return $valor;
    }
    return $prefijo_relativo . $valor;
}
