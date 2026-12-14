<?php

declare(strict_types=1);

namespace FitVale\Services;

use FitVale\Core\Env;
use FitVale\Core\HttpException;
use FitVale\Repositories\ImagemRepository;

/**
 * Salva imagens enviadas pelo app NO BANCO. O disco do Render é temporário
 * (apagado a cada deploy/reinício), então arquivos gravados em pasta se perderiam.
 */
final class ImagemService
{
    private const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private ImagemRepository $imagens)
    {
    }

    /** @param array<string,mixed> $file entrada de $_FILES */
    public function salvar(array $file): int
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new HttpException(413, 'A imagem é grande demais.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw HttpException::badRequest('Falha ao receber a imagem.');
        }

        $maxBytes = Env::int('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);
        $size = (int) filesize($file['tmp_name']);
        if ($size > $maxBytes) {
            throw new HttpException(413, sprintf('A imagem deve ter no máximo %.1f MB.', $maxBytes / 1048576));
        }

        // O tipo é detectado pelo conteúdo, nunca pelo que o cliente diz.
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED, true)) {
            throw new HttpException(415, 'Formato de imagem não suportado (use JPG, PNG ou WebP).');
        }

        return $this->imagens->criar($mime, $size, (string) file_get_contents($file['tmp_name']));
    }

}
