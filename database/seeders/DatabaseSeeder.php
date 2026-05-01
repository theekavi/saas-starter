<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alice = User::factory()->create([
            'name' => 'Alice Owner',
            'email' => 'alice@example.com',
            'password' => Hash::make('password'),
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob Member',
            'email' => 'bob@example.com',
            'password' => Hash::make('password'),
        ]);

        $workspace = Workspace::create([
            'name' => 'Acme Inc',
            'owner_id' => $alice->id,
        ]);

        $workspace->members()->attach($alice->id, ['role' => 'owner', 'joined_at' => now()]);
        $workspace->members()->attach($bob->id, ['role' => 'member', 'joined_at' => now()]);

        // Bind workspace context for the seeded projects
        app()->instance('current_workspace', $workspace);
        Project::factory(5)->create();

        $this->command->info('Seeded:');
        $this->command->info('  Owner:  alice@example.com / password');
        $this->command->info('  Member: bob@example.com / password');
        $this->command->info("  Workspace: {$workspace->name} ({$workspace->slug})");
    }
}
