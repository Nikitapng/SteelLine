<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (Status::TITLES as $title) {
            Status::firstOrCreate(['title' => $title]);
        }

        $this->call(EquipmentSeeder::class);

        // role не входит в Fillable (защита от mass assignment), поэтому forceFill
        User::firstOrNew(['login' => 'administrator'])->forceFill([
            'lastname' => 'Главный',
            'firstname' => 'механик',
            'tel' => '+70000000000',
            'email' => 'admin@steelline.local',
            'password' => 'administrator',
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();
    }
}
