<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Enums\RoleCode;
use Illuminate\Database\Seeder;

/** Data untuk pengembangan lokal. Role dan permission dibuat oleh migration. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call([LearningContentSeeder::class, ConversationSeeder::class]);

        if (User::where('email', 'test@example.com')->exists()) {
            return;
        }

        User::factory()->withRole(RoleCode::Student)->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
