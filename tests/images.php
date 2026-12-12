<?php declare(strict_types=1);

use App\Service\XmuTeamImage;
use Symfony\Component\HttpFoundation\File\UploadedFile;

require ($argv[1] ?? throw new RuntimeException('请指定 DOMserver 的 webapp 目录。')) . '/vendor/autoload.php';

function thumbnail(string $data): string
{
    $temp = tmpfile();
    try {
        fwrite($temp, $data);
        fflush($temp);
        $upload = new UploadedFile(stream_get_meta_data($temp)['uri'], 'sample.png', 'image/png', null, true);
        return XmuTeamImage::thumbnail($upload);
    } finally {
        fclose($temp);
    }
}

$source = imagecreatetruecolor(48, 48);
imagefill($source, 0, 0, imagecolorallocate($source, 0, 64, 128));
foreach (['imagepng', 'imagejpeg', 'imagewebp'] as $encode) {
    ob_start();
    $encode($source);
    $data = ob_get_clean();
    $png = thumbnail($data);
    [$width, $height, $type] = getimagesizefromstring($png);
    $decoded = imagecreatefromstring($png);
    if ([$width, $height, $type] !== [96, 72, IMAGETYPE_PNG]
        || imagecolorat($decoded, 11, 36) >> 24 !== 127
        || imagecolorat($decoded, 12, 36) >> 24 !== 0) {
        throw new RuntimeException("$encode 缩略图尺寸、比例或透明度错误。");
    }
}

foreach (['<svg/>', 'text', str_pad($data, XmuTeamImage::MAX_BYTES + 1, ' ')] as $invalid) {
    try {
        thumbnail($invalid);
        throw new RuntimeException('应拒绝无效文件。');
    } catch (InvalidArgumentException) {
    }
}
echo "榜单图片格式、缩放和大小限制检查通过。\n";
