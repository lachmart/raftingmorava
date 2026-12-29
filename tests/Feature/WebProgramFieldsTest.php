<?php

namespace Tests\Feature;

use App\Filament\Resources\TripPrograms\Pages\EditTripProgram;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WebProgramFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithRole('Superadmin'));
    }

    public function test_superadmin_saves_web_fields_of_a_program(): void
    {
        $program = TripProgram::create(['name' => 'Nebe a voda', 'instructor_reward' => 0]);
        $raft = Vessel::where('slug', 'raft')->first();

        Livewire::test(EditTripProgram::class, ['record' => $program->getRouteKey()])
            ->fillForm([
                'published' => true,
                'title' => ['cs' => '1 denní Nebe a Voda', 'en' => 'Sky and Water'],
                'slug' => ['cs' => '1-denni-nebe-a-voda', 'en' => 'sky-and-water'],
                'perex' => ['cs' => 'Rafting a lanové centrum.'],
                'difficulty' => 'easy',
                'min_age' => 12,
                'group_min' => 15,
                'group_max' => 150,
                'vessels' => [$raft->id],
                'itinerary' => [['time' => '9:00', 'text' => ['cs' => 'Sraz', 'en' => 'Meeting']]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $program->refresh();
        $this->assertTrue($program->published);
        $this->assertSame('Sky and Water', $program->translated('title', 'en'));
        $this->assertSame('Rafting a lanové centrum.', $program->translated('perex', 'en'));
        $this->assertSame([$raft->id], $program->vessels->pluck('id')->all());
        $this->assertSame('Meeting', $program->itinerary[0]['text']['en']);
    }

    public function test_uploaded_photos_are_stored_and_served_by_the_api(): void
    {
        Storage::fake('uploads', ['url' => 'https://system.example.com/uploads']);
        $program = TripProgram::create(['name' => 'S fotkou', 'instructor_reward' => 0, 'title' => ['cs' => 'S fotkou'], 'slug' => ['cs' => 's-fotkou'], 'published' => true]);

        Livewire::test(EditTripProgram::class, ['record' => $program->getRouteKey()])
            ->fillForm([
                'cover' => ['path' => [UploadedFile::fake()->image('raft.jpg', 800, 600)], 'alt' => ['cs' => 'Raft', 'en' => null]],
                'gallery' => [['path' => [UploadedFile::fake()->image('g.jpg', 300, 200)], 'alt' => ['cs' => null, 'en' => null]]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('uploads')->assertExists($program->refresh()->cover['path']);
        $data = $this->getJson('/api/v1/programs/s-fotkou')->assertOk()
            ->assertJsonPath('data.cover.width', 800)->assertJsonPath('data.cover.alt', 'Raft')
            ->assertJsonPath('data.gallery.0.height', 200)->json('data');
        $this->assertStringStartsWith('https://system.example.com/uploads/programs/', $data['cover']['url']);
    }

    public function test_published_program_needs_a_czech_title_and_slug(): void
    {
        $program = TripProgram::create(['name' => 'Bez textů', 'instructor_reward' => 0]);

        Livewire::test(EditTripProgram::class, ['record' => $program->getRouteKey()])
            ->fillForm(['published' => true])
            ->call('save')
            ->assertHasFormErrors(['title.cs', 'slug.cs']);
    }

    public function test_unpublished_program_saves_without_web_texts(): void
    {
        $program = TripProgram::create(['name' => 'Dvoudenní — obecně', 'instructor_reward' => 1800]);

        Livewire::test(EditTripProgram::class, ['record' => $program->getRouteKey()])
            ->fillForm(['published' => false])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_saving_a_program_bumps_the_content_version(): void
    {
        $before = SiteSetting::current()->content_version;

        TripProgram::create(['name' => 'Nový', 'instructor_reward' => 0]);

        $this->assertGreaterThan($before, SiteSetting::current()->content_version);
    }
}
