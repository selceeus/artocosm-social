<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArtocosmCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_profile(): void
    {
        $response = $this->post('/register', [
            'name' => 'Art Creator',
            'email' => 'creator@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('profiles', [
            'username' => 'creator',
            'display_name' => 'Art Creator',
        ]);
    }

    public function test_owner_can_create_and_delete_a_post(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/v1/posts', [
            'caption' => 'A study in light #light',
            'visibility' => 'public',
            'status' => 'published',
            'comments_enabled' => true,
            'media' => [
                UploadedFile::fake()->image('study.jpg', 800, 600),
            ],
        ]);

        $response->assertCreated();
        $post = Post::where('caption', 'A study in light #light')->firstOrFail();
        $this->assertDatabaseHas('post_media', ['post_id' => $post->id]);
        $path = $post->media()->firstOrFail()->storage_path;
        Storage::disk('local')->assertExists($path);

        $this->actingAs($user)->deleteJson('/api/v1/posts/'.$post->ulid)
            ->assertOk();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_post_upload_requires_the_current_xsrf_cookie_token(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->app['env'] = 'production';
        $this->actingAs($user)->withSession(['_token' => 'current-token']);

        $this->postJson('/api/v1/posts', [])->assertStatus(419);

        $encrypter = app('encrypter');
        $prefix = CookieValuePrefix::create('XSRF-TOKEN', $encrypter->getKey());
        $staleToken = $encrypter->encrypt($prefix.'old-token', false);
        $currentToken = $encrypter->encrypt($prefix.'current-token', false);

        $this->withHeader('X-XSRF-TOKEN', $staleToken)
            ->postJson('/api/v1/posts', [])
            ->assertStatus(419);

        $this->withHeader('X-XSRF-TOKEN', $currentToken)
            ->postJson('/api/v1/posts', [
                'caption' => 'A secure upload',
                'visibility' => 'public',
                'status' => 'published',
                'media' => [UploadedFile::fake()->image('study.jpg')],
            ])->assertCreated();
    }

    public function test_user_cannot_delete_another_users_post(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post = $owner->posts()->create([
            'caption' => 'Private study',
            'visibility' => 'public',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->actingAs($other)
            ->deleteJson('/api/v1/posts/'.$post->ulid)
            ->assertForbidden();
    }

    public function test_published_public_media_is_served_from_private_storage(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $owner->profile()->create(['username' => 'creator', 'display_name' => 'Creator']);
        $post = $owner->posts()->create([
            'visibility' => 'public',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $post->media()->create([
            'storage_path' => 'posts/example.png',
            'media_type' => 'image',
            'mime_type' => 'image/png',
            'file_size' => 5,
            'position' => 0,
        ]);
        Storage::disk('local')->put('posts/example.png', 'image');

        $this->get('/storage/posts/example.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertStreamedContent('image');
        $this->get('/storage/posts/missing.png')->assertNotFound();
    }

    public function test_private_media_requires_owner_or_unblocked_approved_follower(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $owner->profile()->create([
            'username' => 'private-creator',
            'display_name' => 'Private creator',
            'is_private' => true,
        ]);
        $post = $owner->posts()->create([
            'visibility' => 'followers',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $post->media()->create([
            'storage_path' => 'posts/private.png',
            'media_type' => 'image',
            'mime_type' => 'image/png',
            'file_size' => 5,
            'position' => 0,
        ]);
        Storage::disk('local')->put('posts/private.png', 'image');

        $this->get('/storage/posts/private.png')->assertNotFound();
        $this->actingAs($viewer)->get('/storage/posts/private.png')->assertNotFound();
        $follow = Follow::create([
            'follower_id' => $viewer->id,
            'following_id' => $owner->id,
        ]);
        $this->get('/storage/posts/private.png')->assertNotFound();
        $owner->profile->update(['is_private' => false]);
        $this->get('/storage/posts/private.png')->assertNotFound();
        $owner->profile->update(['is_private' => true]);
        $post->update(['visibility' => 'public']);
        $this->get('/storage/posts/private.png')->assertNotFound();
        $follow->update(['accepted_at' => now()]);
        $this->get('/storage/posts/private.png')->assertOk();

        $post->update(['status' => 'draft']);
        $this->get('/storage/posts/private.png')->assertNotFound();
        $this->actingAs($owner)->get('/storage/posts/private.png')->assertOk();
        $post->update(['status' => 'published']);

        $block = Block::create(['blocker_id' => $owner->id, 'blocked_id' => $viewer->id]);
        $this->actingAs($viewer)->get('/storage/posts/private.png')->assertNotFound();
        $block->delete();
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $owner->id]);
        $this->get('/storage/posts/private.png')->assertNotFound();
        $post->delete();
        $this->actingAs($owner)->get('/storage/posts/private.png')->assertNotFound();
    }
}
