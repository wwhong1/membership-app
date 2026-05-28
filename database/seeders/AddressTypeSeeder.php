<?php

namespace Database\Seeders;

use App\Models\AddressType;
use Illuminate\Database\Seeder;

class AddressTypeSeeder extends Seeder
{
    /**
     * Seed the address_types table with default types.
     *
     * Uses updateOrCreate to be idempotent — safe to run multiple times.
     */
    public function run(): void
    {
        $types = [
            'Residential Address',
            'Correspondence Address',
        ];

        foreach ($types as $name) {
            AddressType::updateOrCreate(
                ['name' => $name],
                ['name' => $name]
            );
        }
    }
}
