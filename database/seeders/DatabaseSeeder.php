<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Администратор
        User::create([
            'name' => 'Администратор',
            'email' => '2dm1nu5r@gmail.com',
            'password' => Hash::make('admin1'),
            'role' => 'admin',
        ]);

        // Создаем тестового пользователя
        User::create([
            'name' => 'Данил',
            'email' => 'shakurovdanil106@gmail.com',
            'password' => Hash::make('10656443'),
            'role' => 'user',
        ]);

        // Запускаем сидеры для шаблонов и файлов
        $this->call([
            TemplateSeeder::class,
        ]);
    }
}