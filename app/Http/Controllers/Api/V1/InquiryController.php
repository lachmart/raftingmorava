<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Inquiry;
use App\Models\ProgramDeparture;
use App\Models\SiteSetting;
use App\Models\TripProgram;
use App\Notifications\NewWebInquiryNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

// Inquiry from the new website's form – sent straight from the browser, so no token. Spam protection:
// honeypot, minimum fill time, rate limit. An inquiry is not a booking.
class InquiryController extends Controller
{
    /** Bots submit instantly; people don't. */
    private const MIN_FILL_SECONDS = 3;

    private const MESSAGES = [
        'cs' => [
            'summary' => 'Zkontrolujte prosím vyplněné údaje.',
            'required' => 'Toto pole je povinné.',
            'email' => 'Zadejte platný e-mail.',
            'max' => 'Text je příliš dlouhý.',
            'accepted' => 'Bez souhlasu nelze poptávku odeslat.',
            'default' => 'Neplatná hodnota.',
            'program' => 'Tento výlet už není v nabídce.',
            'departure' => 'Vybraný termín už není k dispozici. Zvolte prosím jiný.',
            'departure_required' => 'Vyberte prosím jeden z vypsaných termínů.',
            'too_fast' => 'Formulář byl odeslán příliš rychle. Zkuste to prosím znovu.',
        ],
        'en' => [
            'summary' => 'Please check the form.',
            'required' => 'This field is required.',
            'email' => 'Enter a valid e-mail address.',
            'max' => 'The text is too long.',
            'accepted' => 'The inquiry cannot be sent without your consent.',
            'default' => 'Invalid value.',
            'program' => 'This trip is no longer available.',
            'departure' => 'The selected date is no longer available. Please choose another one.',
            'departure_required' => 'Please choose one of the listed dates.',
            'too_fast' => 'The form was sent too quickly. Please try again.',
        ],
    ];

    public function store(Request $request): JsonResponse
    {
        // Honeypot – pretend success, store nothing.
        if (filled($request->input('website'))) {
            return response()->json(['data' => ['id' => null]], 201);
        }

        $lang = $request->input('lang') === 'en' ? 'en' : 'cs';
        $text = self::MESSAGES[$lang];
        $type = $request->input('type') === 'rental' ? 'rental' : 'program';

        $validator = Validator::make($request->all(), [
            'type' => ['nullable', Rule::in(['program', 'rental'])],
            'program_id' => ['nullable', 'integer'],
            'departure_id' => ['nullable', 'integer'],
            'items' => [$type === 'rental' ? 'required' : 'nullable', 'array', 'max:50'],
            'items.*.equipment_id' => ['required', 'integer', Rule::exists('equipment', 'id')->where('public', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'approximate_dates' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'people_count' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'note' => ['nullable', 'string', 'max:5000'],
            'lang' => ['nullable', Rule::in(['cs', 'en'])],
            'consent' => ['accepted'],
            'started_at' => ['required', 'integer'],
        ], [
            'required' => $text['required'],
            'email' => $text['email'],
            'max' => $text['max'],
            'consent.accepted' => $text['accepted'],
            ...array_fill_keys(['integer', 'array', 'string', 'in', 'exists', 'min'], $text['default']),
        ]);

        $program = $departure = null;

        $validator->after(function ($validator) use ($request, $type, $text, &$program, &$departure) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if (now()->timestamp - (int) $request->input('started_at') < self::MIN_FILL_SECONDS) {
                $validator->errors()->add('started_at', $text['too_fast']);

                return;
            }
            if ($type === 'rental') {
                return;
            }

            if ($request->filled('program_id')) {
                $program = TripProgram::where('published', true)->find($request->integer('program_id'));
                if (! $program) {
                    $validator->errors()->add('program_id', $text['program']);

                    return;
                }
            }

            if ($request->filled('departure_id')) {
                // Must belong to the program, be public, not over and still take inquiries.
                $departure = $program?->visibleDepartures()
                    ->first(fn (ProgramDeparture $d) => $d->id === $request->integer('departure_id') && $d->isBookable());
                if (! $departure) {
                    $validator->errors()->add('departure_id', $text['departure']);
                }
            } elseif ($program?->schedule_mode === 'fixed'
                && $program->visibleDepartures()->contains(fn (ProgramDeparture $d) => $d->isBookable())) {
                $validator->errors()->add('departure_id', $text['departure_required']);
            }
        });

        if ($validator->fails()) {
            return response()->json(['message' => $text['summary'], 'errors' => $validator->errors()], 422);
        }

        $input = $validator->validated();
        $data = [
            'type' => $type,
            'lang' => $lang,
            'program_id' => $program?->id,
            'departure_id' => $departure?->id,
            'proposed_program_name' => $type === 'rental' ? 'Půjčovna' : ($program?->translated('title') ?: $program?->name),
            // Kept as text too, so the date survives a deleted departure.
            'approximate_dates' => $departure?->label() ?? ($input['approximate_dates'] ?? null),
            'items' => $type === 'rental'
                ? array_map(fn ($i) => ['equipment_id' => (int) $i['equipment_id'], 'quantity' => (int) $i['quantity']], array_values($input['items']))
                : null,
            'client_name' => $input['name'],
            'client_email' => $input['email'],
            'client_phone' => $input['phone'] ?? null,
            'people_count' => $input['people_count'] ?? null,
            'note' => $input['note'] ?? null,
            'consent_at' => now(),
        ];

        // Repeated submit within a few minutes updates the untouched inquiry instead of duplicating it.
        // A different departure is a different inquiry.
        $inquiry = Inquiry::query()
            ->where('client_email', $data['client_email'])
            ->where('type', $type)
            ->where('program_id', $data['program_id'])
            ->where('departure_id', $data['departure_id'])
            ->where('source', 'web')
            ->where('status', 'new')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->latest('id')
            ->first();

        if ($inquiry) {
            $inquiry->update($data);
        } else {
            $inquiry = Inquiry::create($data + ['status' => 'new', 'source' => 'web']);
        }

        $this->notifyOffice($inquiry);

        return response()->json(['data' => ['id' => $inquiry->id]], 201);
    }

    /** A mail failure must not lose the inquiry – it's already stored. */
    private function notifyOffice(Inquiry $inquiry): void
    {
        $recipient = SiteSetting::current()->inquiry_notify_email ?: config('company.email');

        try {
            Notification::route('mail', $recipient)->notify(new NewWebInquiryNotification($inquiry));
        } catch (Throwable $e) {
            Log::error('Office e-mail about a web inquiry could not be sent.', ['inquiry_id' => $inquiry->id, 'exception' => $e->getMessage()]);
        }
    }
}
