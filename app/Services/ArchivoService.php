<?php
declare(strict_types=1);

/**
 * Servicio de carga segura de archivos (avatares y comprobantes de pago).
 * Valida tamaño máximo, extensión y MIME real con finfo (sin confiar en el navegador).
 */
class ArchivoService
{
    public const MAX_BYTES = 2097152; // 2 MB

    /**
     * Guarda una imagen o comprobante validado en uploads/{subcarpeta}/
     * Retorna ['ruta' => string|null, 'error' => string|null].
     */
    public static function subirArchivo(array $archivo, string $subcarpeta, bool $permitirPdf = false): array
    {
        if (empty($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ruta' => null, 'error' => null];
        }

        if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ruta' => null, 'error' => 'Error al subir el archivo. Verifica que no exceda 2 MB.'];
        }

        if ((int)$archivo['size'] > self::MAX_BYTES) {
            return ['ruta' => null, 'error' => 'El archivo supera el tamaño máximo permitido de 2 MB.'];
        }

        $tmpPath = (string)$archivo['tmp_name'];
        if (!is_uploaded_file($tmpPath)) {
            return ['ruta' => null, 'error' => 'Origen de archivo no válido.'];
        }

        $permitidos = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if ($permitirPdf) {
            $permitidos['application/pdf'] = 'pdf';
        }

        $mimeReal = '';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeReal = (string)$finfo->file($tmpPath);
        } elseif (function_exists('mime_content_type')) {
            $mimeReal = (string)mime_content_type($tmpPath);
        } else {
            $imgInfo = @getimagesize($tmpPath);
            if ($imgInfo && !empty($imgInfo['mime'])) {
                $mimeReal = (string)$imgInfo['mime'];
            }
        }

        if (!isset($permitidos[$mimeReal])) {
            $formatosTxt = $permitirPdf ? 'JPG, PNG, WEBP o PDF' : 'JPG, PNG o WEBP';
            return ['ruta' => null, 'error' => 'Formato de archivo no permitido. Usa únicamente ' . $formatosTxt . '.'];
        }

        $dirDestino = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subcarpeta;
        if (!is_dir($dirDestino)) {
            mkdir($dirDestino, 0755, true);
        }

        $nombreSeguro = date('Ymd_His_') . bin2hex(random_bytes(8)) . '.' . $permitidos[$mimeReal];
        $rutaCompleta = $dirDestino . DIRECTORY_SEPARATOR . $nombreSeguro;

        if (!move_uploaded_file($tmpPath, $rutaCompleta)) {
            return ['ruta' => null, 'error' => 'No se pudo almacenar el archivo en el servidor.'];
        }

        return [
            'ruta'  => 'uploads/' . $subcarpeta . '/' . $nombreSeguro,
            'error' => null,
        ];
    }
}
