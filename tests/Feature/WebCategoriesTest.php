<?php

namespace Tests\Feature;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Models\Category;
use App\Models\TripProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class WebCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_the_four_website_categories(): void
    {
        $this->assertSame(
            ['zahranicni-vylety', 'ceske-vylety', 'skolni-vylety', 'firemni-programy'],
            Category::orderBy('sort')->get()->map(fn ($c) => $c->translated('slug'))->all(),
        );
        $this->assertSame('School trips', Category::where('sort', 3)->first()->translated('name', 'en'));
    }

    public function test_superadmin_creates_a_category_with_both_languages(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['cs' => 'Rodiny', 'en' => 'Families'],
                'slug' => ['cs' => 'rodiny', 'en' => 'families'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::where('slug->cs', 'rodiny')->firstOrFail();
        $this->assertSame('Families', $category->translated('name', 'en'));
    }

    public function test_slug_must_be_unique_within_a_language(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['cs' => 'Duplicitní'],
                'slug' => ['cs' => 'skolni-vylety'],
            ])
            ->call('create')
            ->assertHasFormErrors(['slug.cs']);
    }

    public function test_only_superadmin_manages_categories(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->assertFalse(Gate::allows('viewAny', Category::class));

        $this->actingAs($this->userWithRole('Superadmin'));
        $this->assertTrue(Gate::allows('viewAny', Category::class));
    }

    public function test_program_belongs_to_a_website_category(): void
    {
        $category = Category::where('sort', 3)->first();
        $program = TripProgram::create(['name' => 'Svišti', 'web_category_id' => $category->id, 'instructor_reward' => 0]);

        $this->assertTrue($program->webCategory->is($category));
        $this->assertSame(1, $category->programs()->count());
    }
}
