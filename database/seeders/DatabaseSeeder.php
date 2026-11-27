<?php

namespace Database\Seeders;

use App\Models\Hashtag;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $admin = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => 'administrator',
            ]
        );

        $admin->profile()->updateOrCreate(
            ['user_id' => $admin->id],
            [
                'username' => 'testuser',
                'display_name' => 'Test User',
                'bio' => 'Building visual stories in Artocosm.',
                'location' => 'Local',
                'is_private' => false,
            ]
        );

        $members = collect([
            ['Maya Chen', 'maya.chen@example.com', 'mayachen', 'Photographer'],
            ['Theo Brooks', 'theo.brooks@example.com', 'theobrooks', 'Visual artist'],
            ['Nia Rivera', 'nia.rivera@example.com', 'niarivera', 'Digital creator'],
        ]);

        foreach ($members as [$name, $email, $username, $bio]) {
            $member = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );
            $member->profile()->updateOrCreate(
                ['user_id' => $member->id],
                [
                    'username' => $username,
                    'display_name' => $name,
                    'bio' => $bio,
                    'is_private' => false,
                ]
            );

            $post = $member->posts()->create([
                'caption' => 'A new study in light, color, and place #artocosm',
                'visibility' => 'public',
                'status' => 'published',
                'published_at' => now()->subMinutes(rand(5, 240)),
            ]);
            $hashtag = Hashtag::firstOrCreate(['name' => 'artocosm']);
            $post->hashtags()->attach($hashtag->id);
        }
    }
}
