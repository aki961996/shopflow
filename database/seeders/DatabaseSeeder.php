<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::factory()->create(['name' => 'Demo Customer', 'email' => 'customer@example.com']);
        $admin = User::factory()->create(['name' => 'Demo Admin', 'email' => 'admin@example.com']);
        $admin->forceFill(['is_admin' => true])->save();

        Product::factory()->count(10)->create();

        // Postman / curl-ൽ ഉപയോഗിക്കാൻ tokens print ചെയ്യുന്നു (local demo മാത്രം)
        $this->command->info('Customer token: '.$customer->createToken('demo')->plainTextToken);
        $this->command->info('Admin token:    '.$admin->createToken('demo')->plainTextToken);
    }
}
