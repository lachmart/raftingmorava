<?php

namespace Tests\Feature;

use App\Filament\Resources\TripPrograms\Pages\EditTripProgram;
use App\Models\TripProgram;
use App\Models\User;
use App\Support\Web\ImageOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebImageOptimizerTest extends TestCase
{
    use RefreshDatabase;

    /** Noisy picture – compresses badly, like a real photo. */
    private function picture(int $width, int $height, bool $alpha = false, int $grain = 4): \GdImage
    {
        mt_srand(1);
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        for ($y = 0; $y < $height; $y += $grain) {
            for ($x = 0; $x < $width; $x += $grain) {
                $color = imagecolorallocatealpha($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), $alpha && $x < 40 ? 127 : 0);
                imagefilledrectangle($image, $x, $y, $x + $grain - 1, $y + $grain - 1, $color);
            }
        }
        imagesavealpha($image, $alpha);

        return $image;
    }

    private function file(callable $write): string
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        $write($path);

        return $path;
    }

    /** Inserts an EXIF block holding only the orientation tag. */
    private function withOrientation(string $path, int $orientation): void
    {
        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
        $exif = "Exif\0\0".$tiff;
        $jpeg = file_get_contents($path);
        file_put_contents($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
    }

    public function test_large_jpeg_is_shrunk_and_compressed(): void
    {
        $path = $this->file(fn ($p) => imagejpeg($this->picture(2400, 1200), $p, 100));

        $result = ImageOptimizer::optimize($path);

        [$width, $height, $type] = getimagesizefromstring($result['contents']);
        $this->assertSame([1920, 960, IMAGETYPE_JPEG], [$width, $height, $type]);
        $this->assertSame('jpg', $result['extension']);
        $this->assertLessThan(filesize($path) / 2, strlen($result['contents']));
    }

    public function test_photo_is_turned_upright_and_loses_its_exif(): void
    {
        $path = $this->file(function ($p) {
            $image = imagecreatetruecolor(400, 200);
            imagefilledrectangle($image, 0, 0, 199, 199, imagecolorallocate($image, 255, 0, 0));
            imagejpeg($image, $p, 90);
        });
        $this->withOrientation($path, 6);
        $this->assertSame(6, exif_read_data($path)['Orientation']);

        $contents = ImageOptimizer::optimize($path)['contents'];

        $this->assertSame([200, 400], array_slice(getimagesizefromstring($contents), 0, 2));
        // Orientation 6: the left half of the stored picture belongs on top.
        $this->assertGreaterThan(200, imagecolorat(imagecreatefromstring($contents), 100, 50) >> 16 & 0xFF);
        $this->assertStringNotContainsString("Exif\0", $contents);
    }

    public function test_opaque_png_photo_becomes_jpeg_but_transparent_logo_stays_png(): void
    {
        $photo = ImageOptimizer::optimize($this->file(fn ($p) => imagepng($this->picture(600, 400, grain: 1), $p)));
        $this->assertSame('jpg', $photo['extension']);

        $logo = ImageOptimizer::optimize($this->file(fn ($p) => imagepng($this->picture(2400, 400, alpha: true), $p)));
        $this->assertSame('png', $logo['extension']);
        $image = imagecreatefromstring($logo['contents']);
        $this->assertSame(1920, imagesx($image));
        $this->assertSame(127, imagecolorat($image, 2, 2) >> 24 & 0x7F);
    }

    public function test_already_small_photo_is_left_alone(): void
    {
        $path = $this->file(fn ($p) => imagejpeg($this->picture(400, 300), $p, 40));

        $this->assertNull(ImageOptimizer::optimize($path));
    }

    public function test_unreadable_or_unsupported_file_is_left_alone(): void
    {
        $this->assertNull(ImageOptimizer::optimize($this->file(fn ($p) => file_put_contents($p, 'nope'))));
        $this->assertNull(ImageOptimizer::optimize($this->file(fn ($p) => imagegif($this->picture(50, 50), $p))));
    }

    public function test_photo_uploaded_in_the_form_is_optimized(): void
    {
        Storage::fake('uploads', ['url' => 'https://system.example.com/uploads']);
        $user = User::factory()->create(['active' => true]);
        $user->assignRole(Role::findOrCreate('Superadmin'));
        $this->actingAs($user);
        $program = TripProgram::create(['name' => 'Foto', 'instructor_reward' => 0]);
        $path = $this->file(fn ($p) => imagepng($this->picture(2400, 1600), $p));

        Livewire::test(EditTripProgram::class, ['record' => $program->getRouteKey()])
            ->fillForm(['cover' => ['path' => [UploadedFile::fake()->createWithContent('raft.png', file_get_contents($path))], 'alt' => ['cs' => null, 'en' => null]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $cover = $program->refresh()->cover;
        $this->assertStringEndsWith('.jpg', $cover['path']);
        $this->assertSame([1920, 1280], [$cover['width'], $cover['height']]);
        Storage::disk('uploads')->assertExists($cover['path']);
    }
}
