<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            ['workshop' => 'Доменный цех', 'name' => 'Доменная печь', 'inventory' => '001011'],
            ['workshop' => 'Доменный цех', 'name' => 'Ленточный конвейер', 'inventory' => '010342'],
            ['workshop' => 'Доменный цех', 'name' => 'Мостовой кран', 'inventory' => '001205'],

            ['workshop' => 'Сталеплавильный цех', 'name' => 'Конвертер', 'inventory' => '002015'],
            ['workshop' => 'Сталеплавильный цех', 'name' => 'Мостовой кран', 'inventory' => '001877'],
            ['workshop' => 'Сталеплавильный цех', 'name' => 'Ленточный конвейер', 'inventory' => '002310'],

            ['workshop' => 'Прокатный цех', 'name' => 'Прокатный стан', 'inventory' => '004512'],
            ['workshop' => 'Прокатный цех', 'name' => 'Мостовой кран', 'inventory' => '004120'],
            ['workshop' => 'Прокатный цех', 'name' => 'Ленточный конвейер', 'inventory' => '004388'],

            ['workshop' => 'Литейный цех', 'name' => 'Мостовой кран', 'inventory' => '005104'],
            ['workshop' => 'Литейный цех', 'name' => 'Ленточный конвейер', 'inventory' => '005219'],
            ['workshop' => 'Литейный цех', 'name' => 'Конвертер', 'inventory' => '005330'],
        ];

        foreach ($items as $item) {
            Equipment::firstOrCreate(
                ['inventory' => $item['inventory']],
                $item,
            );
        }
    }
}
