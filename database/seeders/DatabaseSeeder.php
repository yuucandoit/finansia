<?php

namespace Database\Seeders;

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
        // User::factory(10)->create();

        User::create([
            'name' => 'Wahyu sanjaya',
            'email' => 'wahyusnjy@gmail.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'approved',
            'ai_base_url' => 'https://api.commandcode.ai/provider/v1/chat/completions',
            'ai_api_key' => 'user_5fb2Fy4KXWQbhDaet4Nf3D6CriieBjKAnGmAgcPHrxK7Kiy5YhnqK6BC96UrhzcKAgLXKVSfMRZnjSKXjPMukams',
            'ai_model' => 'meta/muse-ember'
        ]);

        // Seed dalam urutan yang benar untuk foreign key dependencies
        $this->call([
            BankSeeder::class,        // Bank harus pertama
            CategorySeeder::class,    // Kategori
            SavingSeeder::class,      // Savings setelah bank
            // TransactionSeeder::class, // Transaction terakhir
        ]);
    }
}
