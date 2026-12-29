<?php

namespace Tests\Feature;

use App\Models\Concerns\HasTranslatedFields;
use App\Models\SiteSetting;
use App\Support\Web\ImageMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_translated_falls_back_to_czech_when_english_is_missing_or_blank(): void
    {
        $model = new class extends Model {
            use HasTranslatedFields;

            protected $casts = ['title' => 'array'];
        };

        $model->title = ['cs' => 'Výlet', 'en' => 'Trip'];
        $this->assertSame('Trip', $model->translated('title', 'en'));
        $this->assertSame('Výlet', $model->translated('title', 'cs'));

        $model->title = ['cs' => 'Výlet', 'en' => ''];
        $this->assertSame('Výlet', $model->translated('title', 'en'));

        $model->title = ['cs' => 'Výlet', 'en' => '<p></p>'];
        $this->assertSame('Výlet', $model->translated('title', 'en'));

        $model->title = ['cs' => 'Výlet'];
        $this->assertSame('Výlet', $model->translated('title', 'en'));
    }

    public function test_image_meta_reads_dimensions_from_the_uploads_disk(): void
    {
        Storage::fake('uploads');
        Storage::disk('uploads')->putFileAs('test', UploadedFile::fake()->image('a.jpg', 640, 480), 'a.jpg');

        $image = ImageMeta::fill(['path' => 'test/a.jpg', 'alt' => ['cs' => 'Raft']]);

        $this->assertSame(['path' => 'test/a.jpg', 'width' => 640, 'height' => 480, 'alt' => ['cs' => 'Raft', 'en' => null]], $image);
        $this->assertNull(ImageMeta::fill(['path' => null]));
        $this->assertSame([], ImageMeta::fillMany([['path' => ''], null]));
    }

    public function test_content_version_starts_at_zero_and_bumps(): void
    {
        $this->assertSame(0, SiteSetting::current()->content_version);

        SiteSetting::bumpContentVersion();
        SiteSetting::bumpContentVersion();

        $this->assertSame(2, SiteSetting::current()->content_version);
        $this->assertSame(1, SiteSetting::count());
    }

    public function test_uploads_disk_points_to_public_uploads(): void
    {
        $this->assertSame(public_path('uploads'), config('filesystems.disks.uploads.root'));
    }
}
