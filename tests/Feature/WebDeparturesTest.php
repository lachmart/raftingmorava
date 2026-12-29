<?php

namespace Tests\Feature;

use App\Filament\Resources\TripPrograms\Pages\EditTripProgram;
use App\Filament\Resources\TripPrograms\RelationManagers\DeparturesRelationManager;
use App\Models\ProgramDeparture;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class WebDeparturesTest extends TestCase
{
    use RefreshDatabase;

    private TripProgram $program;

    protected function setUp(): void
    {
        parent::setUp();
        $this->program = TripProgram::create(['name' => 'Soča', 'published' => true, 'title' => ['cs' => 'Soča'], 'slug' => ['cs' => 'soca'],
            'instructor_reward' => 0, 'number_of_days' => 3, 'schedule_mode' => 'both']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function departure(string $from, string $to, array $data = []): ProgramDeparture
    {
        return $this->program->departures()->create($data + ['start_date' => $from, 'end_date' => $to, 'status' => 'open']);
    }

    private function ids(): array
    {
        return $this->getJson('/api/v1/programs/soca')->assertOk()->json('data.departures.*.id');
    }

    public function test_departure_leaves_the_website_at_prague_midnight_but_stays_in_the_system(): void
    {
        $july = $this->departure('2027-07-29', '2027-07-31', ['status' => 'last_places']);
        $august = $this->departure('2027-08-05', '2027-08-08');

        Carbon::setTestNow(Carbon::parse('2027-07-31 23:59', 'Europe/Prague'));
        $this->assertSame([$july->id, $august->id], $this->ids());

        // Still 31 July in UTC – the app's own timezone must not matter.
        Carbon::setTestNow(Carbon::parse('2027-08-01 00:00', 'Europe/Prague'));
        $this->assertSame([$august->id], $this->ids());
        $this->assertSame('last_places', $july->fresh()->status);
    }

    public function test_departure_shape_order_and_bookability(): void
    {
        Carbon::setTestNow('2027-07-30 10:00');
        $full = $this->departure('2027-08-25', '2027-08-27', ['status' => 'full']);
        $open = $this->departure('2027-08-05', '2027-08-08', ['provisional' => true]);
        $running = $this->departure('2027-07-29', '2027-07-31');
        $this->departure('2027-09-01', '2027-09-02', ['published' => false]);

        $row = fn ($d, $from, $to, $status, $provisional, $bookable) => ['id' => $d->id, 'start_date' => $from, 'end_date' => $to, 'status' => $status, 'provisional' => $provisional, 'bookable' => $bookable];
        $this->getJson('/api/v1/programs/soca')->assertJsonPath('data.schedule_mode', 'both')->assertJsonPath('data.departures', [
            $row($running, '2027-07-29', '2027-07-31', 'open', false, false),
            $row($open, '2027-08-05', '2027-08-08', 'open', true, true),
            $row($full, '2027-08-25', '2027-08-27', 'full', false, false),
        ]);

        // The same ids in both languages; nothing listed when the program runs by agreement.
        $this->assertSame($this->ids(), $this->getJson('/api/v1/programs/soca?lang=en')->json('data.departures.*.id'));
        $this->program->update(['schedule_mode' => 'on_request']);
        $this->assertSame([], $this->ids());
    }

    public function test_superadmin_adds_a_departure_and_switches_its_status_in_the_table(): void
    {
        Carbon::setTestNow('2027-01-01 10:00');
        $this->actingAs($this->userWithRole('Superadmin'));
        $table = fn () => Livewire::test(DeparturesRelationManager::class, ['ownerRecord' => $this->program, 'pageClass' => EditTripProgram::class]);

        $table()->callTableAction('create', data: ['start_date' => '2027-08-05', 'end_date' => '2027-08-04', 'status' => null])
            ->assertHasTableActionErrors(['end_date', 'status']);
        $table()->callTableAction('create', data: ['start_date' => '2027-08-05', 'end_date' => '2027-08-08', 'status' => 'open'])
            ->assertHasNoTableActionErrors();

        $departure = $this->program->departures()->sole();
        $before = SiteSetting::current()->content_version;
        foreach (['full', 'last_places', 'open'] as $status) {
            $table()->call('updateTableColumnState', 'status', (string) $departure->id, $status);
            $this->assertSame($status, $departure->fresh()->status);
        }
        $this->assertGreaterThan($before, SiteSetting::current()->content_version);
    }

    public function test_past_departures_are_under_their_own_filter(): void
    {
        Carbon::setTestNow('2027-08-02 10:00');
        $past = $this->departure('2027-07-29', '2027-07-31');
        $next = $this->departure('2027-08-05', '2027-08-08');
        $this->actingAs($this->userWithRole('Superadmin'));

        Livewire::test(DeparturesRelationManager::class, ['ownerRecord' => $this->program, 'pageClass' => EditTripProgram::class])
            ->assertCanSeeTableRecords([$next])->assertCanNotSeeTableRecords([$past])
            ->filterTable('period', 'past')
            ->assertCanSeeTableRecords([$past])->assertCanNotSeeTableRecords([$next]);
    }
}
