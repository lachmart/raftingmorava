<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Inquiries from the new website: language, rental items, chosen departure, consent. The language is
// carried over to the trip and picks the English customer e-mail templates (<key>_en).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('lang', 2)->default('cs');
            $table->string('type', 10)->default('program');
            $table->json('items')->nullable();
            $table->foreignId('departure_id')->nullable()->constrained('program_departures')->nullOnDelete();
            $table->timestamp('consent_at')->nullable();
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->string('lang', 2)->default('cs');
        });

        foreach ($this->templates() as $key => [$name, $description, $subject, $body]) {
            DB::table('email_templates')->insert([
                'key' => $key, 'name' => $name, 'description' => $description,
                'subject' => $subject, 'body' => $body,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('email_templates')->whereIn('key', array_keys($this->templates()))->delete();

        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn('lang'));
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('departure_id');
            $table->dropColumn(['lang', 'type', 'items', 'consent_at']);
        });
    }

    /** @return array<string, array{string, string, string, string}> key => [name, description, subject, body] */
    private function templates(): array
    {
        return [
            'inquiry_confirmation_en' => [
                'Potvrzení poptávky zákazníkovi (anglicky)',
                'Odešle se místo české šablony, když poptávka přišla z anglické verze webu.',
                'Booking confirmation – {{program_name}}',
                <<<'TXT'
Hello {{client_name}},

thank you for your interest. We confirm your trip "{{program_name}}"
on {{date_range}}, starting at {{start_time}}.

Estimated total price: {{total_price}}.

If you have any questions, contact us at {{company_phone}} or {{company_email}}.

Best regards,
Rafting Morava
TXT,
            ],
            'client_reminder_guided_en' => [
                'Připomínka výletu klientovi (akce s instruktorem, anglicky)',
                'Odešle se místo české šablony u výletů z anglické verze webu.',
                'Reminder – your trip is in 14 days',
                <<<'TXT'
Hello {{client_name}},

this is a reminder that your trip "{{trip_name}}" takes place on {{date_from}}.

Meeting point: {{start_time}} – {{location_name}}
{{location_note}}
Map: {{location_map_url}}

If you have any questions, contact us at {{company_phone}} or {{company_email}}.

Best regards,
Rafting Morava
TXT,
            ],
            'client_reminder_rental_en' => [
                'Připomínka výletu klientovi (půjčovna, anglicky)',
                'Odešle se místo české šablony u výletů z anglické verze webu.',
                'Reminder – you pick up your equipment in 14 days',
                <<<'TXT'
Hello {{client_name}},

this is a reminder that you pick up your equipment ("{{trip_name}}") on {{date_from}}.

Pick-up time and place: {{start_time}} – {{location_name}}
{{location_note}}
Map: {{location_map_url}}

If you have any questions, contact us at {{company_phone}} or {{company_email}}.

Best regards,
Rafting Morava
TXT,
            ],
        ];
    }
};
