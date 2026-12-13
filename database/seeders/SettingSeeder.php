<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::query()->firstOrCreate(
            ['name' => 'wallet.initial_balance'],
            [
                'value' => (string) config('cardvault.wallet.initial_balance'),
                'value_type' => 'decimal',
                'description' => 'Saldo virtual inicial de novas contas.',
            ],
        );

        Setting::query()->firstOrCreate(
            ['name' => 'booster.default_price'],
            [
                'value' => (string) config('cardvault.booster.default_price'),
                'value_type' => 'decimal',
                'description' => 'Preço virtual padrão de novos boosters.',
            ],
        );
    }
}
