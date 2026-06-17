<?php

namespace Database\Seeders;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Seeder;

class FileSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();
        
        if ($user) {
            File::create([
                'name' => 'Диплом по информатике',
                'content' => 'Содержимое диплома...',
                'type' => 'diploma',
                'size' => '2.5 MB',
                'user_id' => $user->id,
            ]);
            
            File::create([
                'name' => 'Сертификат о курсах',
                'content' => 'Содержимое сертификата...',
                'type' => 'certificate',
                'size' => '1.8 MB',
                'user_id' => $user->id,
            ]);
        }
    }
}