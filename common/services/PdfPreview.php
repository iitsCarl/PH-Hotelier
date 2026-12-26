<?php

namespace DevCarl\Common\Services;

/**
 * The picture of the first page of a PDF file of a module, shown by the administration faded behind the icon of a PDF
 * (the card reads as the file, not as a picture). The site itself never shows it.
 *
 * The browser of the administrator draws it (PDF.js) and sends it: the server never reads a PDF. It keeps a JPEG
 * it has drawn again itself from the picture sent, beside the file:
 * medias/<module>/preview/<id of the file>/<name of the file>.jpg. The picture leaves with its file, and a file
 * replaced loses it: the next opening of the form draws it again.
 */
final class PdfPreview
{
    /** Width of the picture kept, in pixels. */
    public const WIDTH = 600;

    /** A picture sent beyond these is refused. */
    private const MAX_BYTES = 4194304;
    private const MAX_SIDE = 5000;

    public static function isPdf(string $filename): bool
    {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'pdf';
    }

    /**
     * Path of the picture under public/: medias/<module>/preview/<id>/<name>.jpg.
     */
    public static function relativePath(string $module, int $fileId, string $filename): string
    {
        $module = preg_match('/^[a-z][a-z0-9_]*$/', $module) ? $module : '';
        $name = pathinfo(basename($filename), PATHINFO_FILENAME);

        return 'medias/' . $module . '/preview/' . max(0, $fileId) . '/' . ($name !== '' ? $name : 'file') . '.jpg';
    }

    public static function exists(string $module, int $fileId, string $filename): bool
    {
        return self::isPdf($filename) && is_file(SYSBASE . 'public/' . self::relativePath($module, $fileId, $filename));
    }

    /**
     * Keep the picture sent for a PDF by the browser of the administrator: checked as an upload of an image.
     *
     * @param array<string,mixed> $upload An entry of $_FILES.
     * @return array{path:string,width:int,height:int}
     */
    public static function store(string $module, int $fileId, string $filename, array $upload): array
    {
        UploadService::validate($upload, ['jpg', 'jpeg', 'png'], self::MAX_BYTES);

        return self::keep($module, $fileId, $filename, (string) $upload['tmp_name']);
    }

    /**
     * Draw the picture again with GD at WIDTH and save it as JPEG: nothing of the file sent is kept as it is.
     *
     * @return array{path:string,width:int,height:int}
     */
    public static function keep(string $module, int $fileId, string $filename, string $source): array
    {
        if ($fileId <= 0 || !self::isPdf($filename) || !preg_match('/^[a-z][a-z0-9_]*$/', $module)) {
            throw new \DomainException('Only a PDF file of a module has a preview.');
        }
        if (!function_exists('imagecreatefromjpeg')) {
            throw new \RuntimeException('GD is required to keep the preview of a PDF.');
        }
        $info = @getimagesize($source);
        if (!is_array($info) || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new \DomainException('The preview of a PDF must be a JPEG or PNG picture.');
        }
        [$width, $height] = [(int) $info[0], (int) $info[1]];
        if ($width < 16 || $height < 16 || $width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw new \DomainException('The preview of a PDF has dimensions out of bounds.');
        }
        $image = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($source) : @imagecreatefrompng($source);
        if ($image === false) {
            throw new \DomainException('The preview of a PDF cannot be read.');
        }

        $targetWidth = min(self::WIDTH, $width);
        $targetHeight = max(1, (int) round($height * $targetWidth / $width));
        $copy = imagecreatetruecolor($targetWidth, $targetHeight);
        // A page without background is drawn on white, as a reader shows it.
        imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $relative = self::relativePath($module, $fileId, $filename);
        $target = SYSBASE . 'public/' . $relative;
        UploadService::ensureDirectory(dirname($target));
        $temporary = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $saved = imagejpeg($copy, $temporary, 82);
        if (!$saved || !@rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('The preview of a PDF could not be saved.');
        }
        @chmod($target, 0644);

        return ['path' => $relative, 'width' => $targetWidth, 'height' => $targetHeight];
    }

    /**
     * Remove the picture of a file (deleted, replaced).
     */
    public static function forget(string $module, int $fileId): void
    {
        if ($fileId <= 0 || !preg_match('/^[a-z][a-z0-9_]*$/', $module)) {
            return;
        }
        $directory = SYSBASE . 'public/medias/' . $module . '/preview/' . $fileId;
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..' && is_file($directory . '/' . $entry)) {
                @unlink($directory . '/' . $entry);
            }
        }
        @rmdir($directory);
    }
}
