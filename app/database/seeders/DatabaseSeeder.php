<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password) {
            User::updateOrCreate(['email' => $email], ['name' => env('ADMIN_NAME', 'Michel'), 'password' => $password]);
        }

        Person::me();
        Card::default();
    }
}
