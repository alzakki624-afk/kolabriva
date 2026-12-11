<?php

namespace Tests\Unit;

use App\Services\RasterImage;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class AvatarImageTest extends TestCase
{
    public function test_jpeg_orientation_is_applied_before_exif_is_removed(): void
    {
        $image = imagecreatetruecolor(100, 80);
        imagefilledrectangle($image, 0, 0, 99, 39, imagecolorallocate($image, 240, 0, 0));
        imagefilledrectangle($image, 0, 40, 99, 79, imagecolorallocate($image, 0, 0, 240));
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();

        // TIFF IFD0 orientation 6 means the camera held the top edge at the right.
        $ifd = "II".pack('vVv', 42, 8, 1).pack('vvVvvV', 0x0112, 3, 1, 6, 0, 0);
        $exif = "Exif\0\0".$ifd;
        $jpeg = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $file = UploadedFile::fake()->createWithContent('camera.jpg', $jpeg);
        $bytes = (new RasterImage())->avatar($file);
        $photo = imagecreatefromstring($bytes);
        $left = imagecolorsforindex($photo, imagecolorat($photo, 40, 190));
        $right = imagecolorsforindex($photo, imagecolorat($photo, 344, 190));
        $this->assertGreaterThan($left['red'], $left['blue']);
        $this->assertGreaterThan($right['blue'], $right['red']);
        $this->assertStringNotContainsString("Exif\0\0", $bytes);
    }
}
