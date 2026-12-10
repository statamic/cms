<?php

namespace Tests\Imaging;

use Intervention\Image\Exceptions\DecoderException;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Imaging\Intervention;
use Tests\TestCase;

class InterventionTest extends TestCase
{
    private $path;

    public function tearDown(): void
    {
        if ($this->path) {
            @unlink($this->path);
        }

        parent::tearDown();
    }

    #[Test]
    public function it_decodes_binary_image_data()
    {
        $image = Intervention::decode(Intervention::manager('gd'), $this->makeImage(20, 10));

        $this->assertEquals(20, $image->width());
        $this->assertEquals(10, $image->height());
    }

    #[Test]
    public function it_does_not_treat_contents_as_a_file_path()
    {
        $this->path = tempnam(sys_get_temp_dir(), 'statamic-intervention-');
        file_put_contents($this->path, $this->makeImage(20, 10));

        $this->expectException(DecoderException::class);

        Intervention::decode(Intervention::manager('gd'), $this->path);
    }

    #[Test]
    public function it_does_not_treat_contents_as_a_data_uri()
    {
        $this->expectException(DecoderException::class);

        Intervention::decode(Intervention::manager('gd'), 'data:image/jpeg;base64,'.base64_encode($this->makeImage(20, 10)));
    }

    #[Test]
    public function it_does_not_treat_contents_as_base64()
    {
        $this->expectException(DecoderException::class);

        Intervention::decode(Intervention::manager('gd'), base64_encode($this->makeImage(20, 10)));
    }

    private function makeImage($width, $height)
    {
        $image = Intervention::create(Intervention::manager('gd'), $width, $height)->fill('ff0000');

        return (string) Intervention::encodeByExtension($image, 'jpg');
    }
}
