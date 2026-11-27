<?php
/*
 * Safe image upload.
 * - checks the real file type from its content (not the name or the browser's claim)
 * - re-draws the picture with GD into a new WebP file: anything hidden inside the
 *   original file (scripts, metadata) is discarded
 * - gives it a random name, so the user never controls the file name or path
 *
 * Errors meant for the user are thrown as InvalidArgumentException.
 */
class ImageUploader
{
    public const MAX_BYTES = 3 * 1024 * 1024;   // 3 MB
    private const MAX_PIXELS = 25_000_000;      // e.g. 5000 x 5000: protects server memory
    private const MIN_WIDTH = 300;
    private const MIN_HEIGHT = 225;
    private const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    // Only files this class created can be deleted (never the seed images or anything else)
    private const GENERATED_NAME = '/^[a-f0-9]{32}\.webp$/';

    /**
     * Saves an uploaded image as a $width x $height WebP (center-cropped) in $dir.
     * Returns the new file name.
     */
    public static function save(array $file, string $dir, int $width, int $height): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('The image is too large (3 MB maximum).');
        }
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Please choose an image.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('The image could not be uploaded. Please try again.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('The image is too large (3 MB maximum).');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('Please upload a JPG, PNG or WebP image.');
        }

        $size = @getimagesize($file['tmp_name']);
        if (!$size) {
            throw new InvalidArgumentException('This file is not a valid image.');
        }
        [$srcWidth, $srcHeight] = $size;
        if ($srcWidth * $srcHeight > self::MAX_PIXELS) {
            throw new InvalidArgumentException('The image dimensions are too large (5000 × 5000 px maximum).');
        }
        if ($srcWidth < self::MIN_WIDTH || $srcHeight < self::MIN_HEIGHT) {
            throw new InvalidArgumentException('The image is too small (at least ' . self::MIN_WIDTH . ' × ' . self::MIN_HEIGHT . ' px).');
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$source) {
            throw new InvalidArgumentException('This image could not be read. Please try another file.');
        }

        // Center-crop to the target ratio, then resize
        $ratio = $width / $height;
        if ($srcWidth / $srcHeight > $ratio) {
            $cropHeight = $srcHeight;
            $cropWidth = (int) round($srcHeight * $ratio);
        } else {
            $cropWidth = $srcWidth;
            $cropHeight = (int) round($srcWidth / $ratio);
        }
        $x = (int) (($srcWidth - $cropWidth) / 2);
        $y = (int) (($srcHeight - $cropHeight) / 2);

        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // white behind transparent PNGs
        imagecopyresampled($canvas, $source, 0, 0, $x, $y, $width, $height, $cropWidth, $cropHeight);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        if (!imagewebp($canvas, "$dir/$name", 72)) {
            throw new RuntimeException("Could not write image to $dir");
        }

        return $name;
    }

    // Deletes an image previously created by save(); ignores any other file name
    public static function delete(string $dir, ?string $name): void
    {
        if ($name && preg_match(self::GENERATED_NAME, $name) && is_file("$dir/$name")) {
            unlink("$dir/$name");
        }
    }
}
