<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/** Upload sécurisé : type réel vérifié (finfo), nom aléatoire, extension imposée. Photos ≤ 8 Mo, vidéos ≤ 10 Mo. */
class Uploader
{
    public const VIDEO_MAX_MB = 10;
    private const TYPES = [
        'image/jpeg' => ['jpg', 'image'], 'image/png' => ['png', 'image'], 'image/webp' => ['webp', 'image'],
        'video/mp4' => ['mp4', 'video'], 'video/webm' => ['webm', 'video'],
    ];

    /** Vérifie un fichier sans le déplacer. @return array{ext:string,kind:string}|string  code d'erreur */
    public static function check(?UploadedFile $f, bool $imageOnly = false, int $maxImageMb = 8): array|string
    {
        if (! $f || ! $f->isValid() || $f->hasMoved()) {
            return 'upload_invalid';
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f->getTempName());
        if (! isset(self::TYPES[$mime])) {
            return 'upload_type';
        }
        [$ext, $kind] = self::TYPES[$mime];
        if ($imageOnly && $kind !== 'image') {
            return 'upload_type';
        }
        $max = ($kind === 'video' ? self::VIDEO_MAX_MB : $maxImageMb) * 1048576;
        if ($f->getSize() > $max) {
            return 'upload_size';
        }
        if ($kind === 'image' && @getimagesize($f->getTempName()) === false) {
            return 'upload_type';
        }
        return ['ext' => $ext, 'kind' => $kind];
    }

    /** @return array{path:string,type:string}|string  chemin relatif + type, ou code d'erreur */
    public static function store(?UploadedFile $f, string $dir, bool $imageOnly = true, int $maxImageMb = 8): array|string
    {
        $c = self::check($f, $imageOnly, $maxImageMb);
        if (is_string($c)) {
            return $c;
        }
        $target = FCPATH . 'uploads/' . $dir;
        if (! is_dir($target) && ! mkdir($target, 0755, true) && ! is_dir($target)) {
            return 'upload_invalid';
        }
        $name = bin2hex(random_bytes(12)) . '.' . $c['ext'];
        if (! $f->move($target, $name)) {
            return 'upload_invalid';
        }
        return ['path' => 'uploads/' . $dir . '/' . $name, 'type' => $c['kind']];
    }

    public static function delete(?string $rel): void
    {
        if ($rel && str_starts_with($rel, 'uploads/') && ! str_contains($rel, '..')) {
            @unlink(FCPATH . $rel);
        }
    }
}
