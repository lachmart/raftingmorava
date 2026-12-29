<?php

namespace Tests\Feature;

use App\Filament\Resources\FaqItems\Pages\ManageFaqItems;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\TeamMembers\Pages\ManageTeamMembers;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\FaqItem;
use App\Models\Partner;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class WebListsTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_creates_items_of_all_four_lists(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(ManageFaqItems::class)
            ->callAction('create', data: ['question' => ['cs' => 'Musím umět plavat?'], 'answer' => ['cs' => 'Ano.'], 'published' => true])
            ->assertHasNoActionErrors();
        Livewire::test(ManageTeamMembers::class)
            ->callAction('create', data: ['name' => 'Radim', 'role' => ['cs' => 'Instruktor', 'en' => 'Instructor'], 'published' => true])
            ->assertHasNoActionErrors();
        Livewire::test(ManageTestimonials::class)
            ->callAction('create', data: ['author' => 'ZŠ Olomouc', 'text' => ['cs' => 'Super den!'], 'published' => true])
            ->assertHasNoActionErrors();
        Livewire::test(ManagePartners::class)
            ->callAction('create', data: ['name' => 'Krásná Morava', 'url' => 'http://www.krasnamorava.cz/', 'published' => true])
            ->assertHasNoActionErrors();

        $this->assertSame('<p>Ano.</p>', FaqItem::first()->translated('answer', 'en'));
        $this->assertSame('Instructor', TeamMember::first()->translated('role', 'en'));
        $this->assertSame(1, Testimonial::count());
        $this->assertSame('http://www.krasnamorava.cz/', Partner::first()->url);
    }

    public function test_only_superadmin_manages_them(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        foreach ([FaqItem::class, TeamMember::class, Testimonial::class, Partner::class] as $model) {
            $this->assertFalse(Gate::allows('viewAny', $model), $model);
        }
    }
}
