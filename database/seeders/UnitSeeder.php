<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    /**
     * Seed standard inventory units from PRD Bab 2A.
     */
    public function run(): void
    {
        $units = [
            ['name' => 'Pieces', 'abbreviation' => 'pcs'],
            ['name' => 'Box', 'abbreviation' => 'box'],
            ['name' => 'Unit', 'abbreviation' => 'unit'],
            ['name' => 'Liter', 'abbreviation' => 'liter'],
            ['name' => 'Kilogram', 'abbreviation' => 'kg'],
        ];

        foreach ($units as $unit) {
            Unit::query()->updateOrCreate(
                ['abbreviation' => $unit['abbreviation']],
                [
                    'name' => $unit['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
