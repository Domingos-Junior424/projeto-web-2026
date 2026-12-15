<?php
// Validar, guardar e apagar imagens

const PASTA_UPLOADS    = __DIR__ . '/../../uploads';
const PASTAS_VALIDAS  = ['pratos', 'galeria'];
const IMG_MAX_BYTES   = 2 * 1024 * 1024;          // 2 MB
const IMG_MAX_PIXEIS  = 25_000_000;
const IMG_LADO_MAX    = 1000;
const IMG_QUALIDADE   = 82;

// Devolve '' se o ficheiro estiver bem, ou a mensagem de erro.
function validarImagem(array $ficheiro): string
{
    if (!function_exists('imagecreatetruecolor')) {
        return 'O servidor não tem a extensão GD ativa.';
    }
    if ($ficheiro['error'] === UPLOAD_ERR_INI_SIZE || $ficheiro['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'A imagem tem mais de 2 MB.';
    }
    if ($ficheiro['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($ficheiro['tmp_name'])) {
        return 'Não foi possível receber a imagem (erro ' . $ficheiro['error'] . ').';
    }
    if ($ficheiro['size'] > IMG_MAX_BYTES) {
        return 'A imagem tem mais de 2 MB.';
    }
    $info = getimagesize($ficheiro['tmp_name']);
    if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return 'A imagem tem de ser JPEG, PNG ou WebP.';
    }
    if ($info[0] * $info[1] > IMG_MAX_PIXEIS) {
        return 'A imagem tem demasiados píxeis (' . $info[0] . ' × ' . $info[1] . ').';
    }
    return '';
}

function guardarImagem(string $temporario, int $id, string $pasta = 'pratos', int $ladoMax = IMG_LADO_MAX, bool $miniatura = false): ?string
{
    if (!in_array($pasta, PASTAS_VALIDAS, true)) {
        return null;
    }
    $destino = PASTA_UPLOADS . '/' . $pasta;
    if (!is_dir($destino) && !mkdir($destino, 0755, true)) {
        return null;
    }

    $info   = getimagesize($temporario);
    $imagem = match ($info['mime']) {
        'image/jpeg' => imagecreatefromjpeg($temporario),
        'image/png'  => imagecreatefrompng($temporario),
        'image/webp' => imagecreatefromwebp($temporario),
        default      => false,
    };
    if ($imagem === false) {
        return null;
    }

    // Endireitar fotografias de telemóvel (etiqueta EXIF)
    if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif   = @exif_read_data($temporario);
        $imagem = match ($exif['Orientation'] ?? 1) {
            3       => imagerotate($imagem, 180, 0),
            6       => imagerotate($imagem, -90, 0),
            8       => imagerotate($imagem, 90, 0),
            default => $imagem,
        };
    }

    // Reduz para caber em $ladoMax, sem aumentar
    $largura = imagesx($imagem);
    $altura  = imagesy($imagem);
    $fator   = min($ladoMax / $largura, $ladoMax / $altura, 1);
    $nova    = imagecreatetruecolor((int) round($largura * $fator), (int) round($altura * $fator));
    imagefill($nova, 0, 0, 0xFFFFFF); // o JPEG não tem transparência
    imagecopyresampled($nova, $imagem, 0, 0, 0, 0, imagesx($nova), imagesy($nova), $largura, $altura);

    $base = $id . '-' . bin2hex(random_bytes(4));
    if (!imagejpeg($nova, "$destino/$base.jpg", IMG_QUALIDADE)) {
        return null;
    }

    if ($miniatura) {
        $f  = max(600 / $largura, 450 / $altura);
        $lu = (int) round(600 / $f);
        $au = (int) round(450 / $f);
        $mini = imagecreatetruecolor(600, 450);
        imagefill($mini, 0, 0, 0xFFFFFF);
        imagecopyresampled($mini, $imagem, 0, 0, (int) (($largura - $lu) / 2), (int) (($altura - $au) / 2), 600, 450, $lu, $au);
        if (!imagejpeg($mini, "$destino/$base-mini.jpg", IMG_QUALIDADE)) {
            @unlink("$destino/$base.jpg");
            return null;
        }
    }
    return "uploads/$pasta/$base.jpg";
}

function apagarImagem(?string $caminho): void
{
    if ($caminho === null || !preg_match('#^uploads/(pratos|galeria)/([A-Za-z0-9\-]+)\.jpg$#', $caminho, $partes)) {
        return;
    }
    $base = PASTA_UPLOADS . '/' . $partes[1] . '/' . $partes[2];
    @unlink($base . '.jpg');
    @unlink($base . '-mini.jpg');
}