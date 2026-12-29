<?php

namespace Tests\Feature;

use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Models\Equipment;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WebLocationEquipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithRole('Superadmin'));
    }

    public function test_location_gets_public_flag_coordinates_and_description(): void
    {
        $location = Location::create(['name' => 'Chomoutov']);

        Livewire::test(EditLocation::class, ['record' => $location->getRouteKey()])
            ->fillForm([
                'public' => true,
                'lat' => '49.6386',
                'lng' => '17.2471',
                'description' => ['cs' => 'Parkoviště u jezera', 'en' => 'Car park by the lake'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $location->refresh();
        $this->assertTrue($location->public);
        $this->assertEquals(49.6386, (float) $location->lat);
        $this->assertSame('Car park by the lake', $location->translated('description', 'en'));
    }

    public function test_equipment_gets_public_name_and_description(): void
    {
        $item = Equipment::create(['name' => 'Raft R6', 'price_per_day' => 1200]);

        Livewire::test(EditEquipment::class, ['record' => $item->getRouteKey()])
            ->fillForm([
                'public' => true,
                'public_name' => ['cs' => 'Raft pro 6 osob', 'en' => 'Raft for 6'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Raft for 6', $item->refresh()->translated('public_name', 'en'));
    }
}
