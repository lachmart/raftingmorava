<?php

namespace Tests\Feature;

use App\Filament\Resources\Regions\Pages\ManageRegions;
use App\Filament\Resources\Vessels\Pages\ManageVessels;
use App\Models\Region;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class WebVesselsRegionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_seeds_the_vessels(): void
    {
        $this->assertSame(['raft', 'kanoe', 'kajak', 'packraft', 'paddleboard'], Vessel::orderBy('sort')->pluck('slug')->all());
    }

    public function test_superadmin_creates_a_region(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(ManageRegions::class)
            ->callAction('create', data: ['name' => ['cs' => 'Soča', 'en' => 'Soča'], 'slug' => 'soca'])
            ->assertHasNoActionErrors();

        $this->assertSame('Soča', Region::where('slug', 'soca')->first()->translated('name', 'en'));
    }

    public function test_vessel_slug_is_unique(): void
    {
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(ManageVessels::class)
            ->callAction('create', data: ['name' => ['cs' => 'Raft 2'], 'slug' => 'raft'])
            ->assertHasActionErrors(['slug']);
    }

    public function test_only_superadmin_manages_them(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        $this->assertFalse(Gate::allows('viewAny', Vessel::class));
        $this->assertFalse(Gate::allows('viewAny', Region::class));
    }
}
