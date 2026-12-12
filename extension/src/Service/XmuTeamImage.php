<?php declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class XmuTeamImage
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const WIDTH = 96;
    private const HEIGHT = 72;

    public static function thumbnail(UploadedFile $upload): string
    {
        if (!$upload->isValid() || $upload->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('请上传不超过 5 MB 的图片。');
        }
        $contents = $upload->getContent();
        $info = @getimagesizefromstring($contents);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            throw new InvalidArgumentException('请选择 JPG、PNG 或 WebP 图片。');
        }
        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width * $height > 16777216 || max($width, $height) > 8192) {
            throw new InvalidArgumentException('图片尺寸过大，请缩小后上传。');
        }
        $source = @imagecreatefromstring($contents);
        if (!$source) {
            throw new InvalidArgumentException('无法读取这张图片，请更换文件。');
        }

        // 保留完整画面和透明背景。只向榜单发送固定尺寸的 PNG。
        $thumb = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagefill($thumb, 0, 0, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        $scale = min(self::WIDTH / $width, self::HEIGHT / $height);
        $w = max(1, (int)round($width * $scale));
        $h = max(1, (int)round($height * $scale));
        imagecopyresampled($thumb, $source, intdiv(self::WIDTH - $w, 2), intdiv(self::HEIGHT - $h, 2),
            0, 0, $w, $h, $width, $height);
        ob_start();
        try {
            imagepng($thumb);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }
}
