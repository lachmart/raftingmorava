<?php

namespace Tests\Feature;

use App\Actions\ConvertInquiryToTrip;
use App\Models\Equipment;
use App\Models\Inquiry;
use App\Models\ProgramDeparture;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Notifications\CustomerInquiryConfirmedNotification;
use App\Notifications\NewWebInquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WebInquiryTest extends TestCase
{
    use RefreshDatabase;

    private TripProgram $program;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Carbon::setTestNow('2027-06-01 10:00');
        $this->program = TripProgram::create(['name' => 'Soča ceník', 'published' => true, 'title' => ['cs' => 'Soča', 'en' => 'Soča river'], 'slug' => ['cs' => 'soca'],
            'instructor_reward' => 0, 'number_of_days' => 3, 'schedule_mode' => 'both']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function departure(array $data = []): ProgramDeparture
    {
        return $this->program->departures()->create($data + ['start_date' => '2027-07-29', 'end_date' => '2027-08-01', 'status' => 'open']);
    }

    private function send(array $data = [])
    {
        return $this->postJson('/api/v1/inquiries', $data + [
            'program_id' => $this->program->id, 'name' => 'Jana Testová', 'email' => 'jana@example.com', 'phone' => '777 000 000',
            'people_count' => 4, 'consent' => true, 'started_at' => now()->timestamp - 20,
        ]);
    }

    public function test_stores_an_inquiry_with_a_departure_and_tells_the_office(): void
    {
        SiteSetting::current()->update(['inquiry_notify_email' => 'poptavky@example.com']);
        $departure = $this->departure();

        $id = $this->send(['departure_id' => $departure->id, 'lang' => 'en'])->assertCreated()->json('data.id');

        $inquiry = Inquiry::findOrFail($id);
        $this->assertSame([$departure->id, 'Soča', '29. 7. – 1. 8. 2027', 'en', 'new', 'web'],
            [$inquiry->departure_id, $inquiry->proposed_program_name, $inquiry->approximate_dates, $inquiry->lang, $inquiry->status, $inquiry->source]);
        $this->assertNotNull($inquiry->consent_at);
        Notification::assertSentOnDemand(NewWebInquiryNotification::class, function ($n, $channels, AnonymousNotifiable $to) {
            $mail = $n->toMail($to);

            return $to->routes['mail'] === 'poptavky@example.com' && $mail->replyTo[0][0] === 'jana@example.com'
                && str_contains($mail->viewData['body'], 'Termín: 29. 7. – 1. 8. 2027');
        });
    }

    public function test_rejects_departures_that_cannot_be_booked(): void
    {
        $other = TripProgram::create(['name' => 'Jiný', 'published' => true, 'schedule_mode' => 'both', 'instructor_reward' => 0]);
        $foreign = $other->departures()->create(['start_date' => '2027-07-29', 'end_date' => '2027-07-30', 'status' => 'open']);

        $bad = [
            $this->departure(['status' => 'full']), $this->departure(['published' => false]), $foreign,
            $this->departure(['start_date' => '2027-05-01', 'end_date' => '2027-05-03']), // over
            $this->departure(['start_date' => '2027-06-01', 'end_date' => '2027-06-03']), // starts today
        ];
        foreach ($bad as $departure) {
            $this->send(['departure_id' => $departure->id])->assertStatus(422)
                ->assertJsonPath('errors.departure_id.0', 'Vybraný termín už není k dispozici. Zvolte prosím jiný.');
            $this->app['cache']->flush(); // rate limit
        }
        $this->assertSame(0, Inquiry::count());
    }

    public function test_schedule_mode_rules(): void
    {
        $departure = $this->departure();
        $this->send(['approximate_dates' => 'někdy v srpnu'])->assertCreated();

        $this->program->update(['schedule_mode' => 'fixed']);
        $this->send()->assertStatus(422)->assertJsonValidationErrors('departure_id');

        $this->program->update(['schedule_mode' => 'on_request']);
        $this->send(['departure_id' => $departure->id])->assertStatus(422)->assertJsonValidationErrors('departure_id');
    }

    public function test_repeated_submit_updates_but_another_departure_is_a_new_inquiry(): void
    {
        $a = $this->departure();
        $b = $this->departure(['start_date' => '2027-08-05', 'end_date' => '2027-08-08']);

        $first = $this->send(['departure_id' => $a->id])->json('data.id');
        $this->assertSame($first, $this->send(['departure_id' => $a->id, 'people_count' => 9])->json('data.id'));
        $this->assertNotSame($first, $this->send(['departure_id' => $b->id])->json('data.id'));

        $this->assertSame(2, Inquiry::count());
        $this->assertSame(9, (int) Inquiry::find($first)->people_count);
    }

    public function test_spam_protection_and_validation_in_the_visitors_language(): void
    {
        $this->send(['website' => 'http://spam'])->assertCreated()->assertJsonPath('data.id', null);
        $this->send(['started_at' => now()->timestamp - 1])->assertStatus(422)->assertJsonValidationErrors('started_at');
        $this->send(['consent' => false, 'lang' => 'en'])->assertStatus(422)
            ->assertJsonPath('errors.consent.0', 'The inquiry cannot be sent without your consent.');
        $this->program->update(['published' => false]);
        $this->send()->assertStatus(422)->assertJsonValidationErrors('program_id');

        $this->assertSame(0, Inquiry::count());
        Notification::assertNothingSent();
    }

    public function test_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->send()->assertCreated();
        }
        $this->send()->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_conversion_keeps_departure_length_language_and_sends_english_mail(): void
    {
        $departure = $this->departure(); // 4 days, the program has 3
        $inquiry = Inquiry::find($this->send(['departure_id' => $departure->id, 'lang' => 'en'])->json('data.id'));

        $trip = app(ConvertInquiryToTrip::class)->handle($inquiry, ['date_from' => '2027-07-29', 'start_time' => '09:00']);

        $this->assertSame(['2027-08-01', 'en', 4], [$trip->date_to->toDateString(), $trip->lang, $trip->days()->count()]);
        $mail = (new CustomerInquiryConfirmedNotification($trip))->toMail(new AnonymousNotifiable);
        $this->assertSame('Booking confirmation – Soča river', $mail->subject);
    }

    public function test_rental_inquiry_becomes_a_rental_trip_with_items_and_price(): void
    {
        $raft = Equipment::create(['name' => 'Raft', 'price_per_day' => 1000, 'public' => true]);
        $hidden = Equipment::create(['name' => 'Interní', 'public' => false]);

        $this->send(['type' => 'rental'])->assertStatus(422)->assertJsonValidationErrors('items');
        $this->send(['type' => 'rental', 'items' => [['equipment_id' => $hidden->id, 'quantity' => 1]]])->assertStatus(422);
        $id = $this->send(['type' => 'rental', 'items' => [['equipment_id' => $raft->id, 'quantity' => 2]]])->assertCreated()->json('data.id');

        $inquiry = Inquiry::find($id);
        $this->assertSame('2× Raft', $inquiry->itemsLabel());
        $trip = app(ConvertInquiryToTrip::class)->handle($inquiry, ['date_from' => '2027-07-10', 'start_time' => '09:00']);
        $this->assertSame(['rental', 2000.0], [$trip->type, (float) $trip->fresh()->total_price]);
    }
}
