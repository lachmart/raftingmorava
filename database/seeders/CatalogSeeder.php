<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\TripProgram;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Catalogs from real data: programs (price lists), rental equipment and locations are loaded from
 * CSV files in database/seeders/data/. Vehicles are samples (not supplied – see README).
 *
 * NOTE: the CSV files keep Czech headers/values (user-supplied data), so $row['...'] keys and the
 * CSV category values below are Czech on purpose. They are mapped to website categories.
 */
class CatalogSeeder extends Seeder
{
    // CSV "kategorie" text → website category slug.
    private const CATEGORY_MAP = [
        'Skolni vylety' => 'skolni-vylety',
        'Vylety v CR' => 'ceske-vylety',
        'Zahranicni vylety' => 'zahranicni-vylety',
    ];

    public function run(): void
    {
        $this->seedPrograms();
        $this->seedEquipment();
        $this->seedLocationsAndVehicles();
    }

    private function seedPrograms(): void
    {
        foreach (CsvReader::read(database_path('seeders/data/seed_programy.csv')) as $row) {
            $name = trim($row['nazev'] ?? '');
            if ($name === '') {
                continue;
            }

            $days = self::number($row['pocet_dni'] ?? null);
            $duration = self::number($row['doba_trvani_min'] ?? null);

            $program = TripProgram::updateOrCreate(
                ['name' => $name], // exact WP name = key for exact-match inquiry pairing
                [
                    'web_category_id' => self::categoryId(self::CATEGORY_MAP[trim($row['kategorie'] ?? '')] ?? 'ceske-vylety'),
                    'price_per_person' => self::number($row['cena_za_osobu'] ?? null),
                    // Empty reward = "by agreement" (null), not 0.
                    'instructor_reward' => self::number($row['odmena_instruktora'] ?? null),
                    'number_of_days' => $days ? (int) $days : 1,
                    'duration_minutes' => $duration ? (int) $duration : null,
                    'active' => true,
                ],
            );

            // Per-day boarding points (pipe-separated: day1|day2|…), from the trip's real start points.
            // Create the location if it does not exist yet.
            $boardings = array_values(array_filter(array_map('trim', explode('|', $row['nastupni_mista'] ?? ''))));
            foreach ($boardings as $i => $boarding) {
                $location = Location::firstOrCreate(['name' => $boarding], ['active' => true]);
                $program->programDays()->updateOrCreate(['order' => $i + 1], ['location_id' => $location->id]);
            }
        }

        // Generic flat rates for multi-day trips without a specific route (see spec 2b.1 / 2e).
        TripProgram::updateOrCreate(['name' => 'Dvoudenní — obecně'],
            ['web_category_id' => self::categoryId('ceske-vylety'), 'price_per_person' => null, 'instructor_reward' => 1800, 'number_of_days' => 2, 'active' => true]);
        TripProgram::updateOrCreate(['name' => 'Třídenní — obecně'],
            ['web_category_id' => self::categoryId('ceske-vylety'), 'price_per_person' => null, 'instructor_reward' => 2700, 'number_of_days' => 3, 'active' => true]);
    }

    private function seedEquipment(): void
    {
        foreach (CsvReader::read(database_path('seeders/data/seed_equipment.csv')) as $row) {
            $name = trim($row['nazev'] ?? '');
            if ($name === '') {
                continue;
            }

            Equipment::updateOrCreate(
                ['name' => $name],
                [
                    'price_per_day' => self::number($row['cena_za_den'] ?? null),
                    'note' => trim($row['poznamka'] ?? '') ?: null,
                    'active' => true,
                ],
            );
        }
    }

    private function seedLocationsAndVehicles(): void
    {
        // Real locations from CSV – only the name is used; other CSV columns are ignored.
        foreach (CsvReader::read(database_path('seeders/data/seed_lokace.csv')) as $row) {
            $name = trim($row['nazev'] ?? '');
            if ($name === '') {
                continue;
            }

            Location::updateOrCreate(
                ['name' => $name],
                ['active' => true],
            );
        }

        // Sample vehicles (not supplied – adjust to reality).
        $vehicles = [
            ['name' => 'Dodávka Ford Transit', 'license_plate' => '1AB 1234', 'capacity' => 9],
            ['name' => 'Mikrobus Mercedes', 'license_plate' => '2CD 5678', 'capacity' => 17],
            ['name' => 'Přívěs na rafty', 'license_plate' => '3EF 9012', 'capacity' => 0],
        ];
        foreach ($vehicles as $v) {
            Vehicle::updateOrCreate(['name' => $v['name']], $v + ['active' => true]);
        }
    }

    private static function categoryId(string $slug): ?int
    {
        return Category::where('slug->cs', $slug)->value('id');
    }

    /** Converts a textual price from CSV to a number, empty → null. */
    private static function number(?string $val): ?float
    {
        $val = trim((string) $val);

        return $val === '' ? null : (float) str_replace([' ', ','], ['', '.'], $val);
    }
}
