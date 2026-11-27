<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hashtag;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $posts = Post::with(['user.profile', 'media', 'hashtags'])
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->latest('published_at')
            ->cursorPaginate(12);

        return response()->json($posts);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:2200'],
            'visibility' => ['required', 'in:public,followers'],
            'status' => ['required', 'in:draft,published,archived'],
            'comments_enabled' => ['boolean'],
            'media' => ['required', 'array', 'min:1', 'max:10'],
            'media.*' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:51200'],
            'alt_text' => ['array'],
            'alt_text.*' => ['nullable', 'string', 'max:500'],
        ]);

        $post = DB::transaction(function () use ($request, $validated): Post {
            $post = $request->user()->posts()->create([
                'caption' => $validated['caption'] ?? null,
                'visibility' => $validated['visibility'],
                'status' => $validated['status'],
                'comments_enabled' => $validated['comments_enabled'] ?? true,
                'published_at' => $validated['status'] === 'published' ? now() : null,
            ]);

            foreach ($request->file('media', []) as $position => $file) {
                $mime = $file->getMimeType() ?: 'application/octet-stream';
                $mediaType = str_starts_with($mime, 'video/') ? 'video' : 'image';
                $path = $file->store('posts', 'local');
                if ($path === false) {
                    throw new \RuntimeException('Unable to store post media.');
                }

                $post->media()->create([
                    'media_type' => $mediaType,
                    'storage_path' => $path,
                    'alt_text' => $validated['alt_text'][$position] ?? null,
                    'mime_type' => $mime,
                    'file_size' => $file->getSize(),
                    'position' => $position,
                ]);
            }

            preg_match_all('/(?:^|\s)#([\pL\pN_]+)/u', (string) ($validated['caption'] ?? ''), $matches);
            $names = collect($matches[1])->map(fn (string $name) => Str::lower($name))->unique();
            foreach ($names as $name) {
                $hashtag = Hashtag::firstOrCreate(['name' => $name]);
                $post->hashtags()->attach($hashtag->id);
                $hashtag->increment('posts_count');
            }

            return $post;
        });

        $post->load(['user.profile', 'media', 'hashtags']);

        return response()->json(['data' => $post], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $post = Post::with(['user.profile', 'media', 'hashtags'])
            ->where('ulid', $id)
            ->firstOrFail();

        return response()->json(['data' => $post]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $post = Post::where('ulid', $id)->firstOrFail();
        abort_unless($request->user()->is($post->user), 403);

        $validated = $request->validate([
            'caption' => ['nullable', 'string', 'max:2200'],
            'visibility' => ['sometimes', 'in:public,followers'],
            'status' => ['sometimes', 'in:draft,published,archived'],
            'comments_enabled' => ['sometimes', 'boolean'],
        ]);

        if (($validated['status'] ?? null) === 'published' && $post->published_at === null) {
            $validated['published_at'] = now();
        }

        $post->update($validated);
        $post->load(['user.profile', 'media', 'hashtags']);

        return response()->json(['data' => $post]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $post = Post::where('ulid', $id)->firstOrFail();
        abort_unless(request()->user()->is($post->user), 403);

        foreach ($post->media as $media) {
            Storage::disk('local')->delete($media->storage_path);
        }
        $post->delete();

        return response()->json(['message' => 'Post deleted']);
    }

    public function archive(string $id)
    {
        $post = Post::where('ulid', $id)->firstOrFail();
        abort_unless(request()->user()->is($post->user), 403);
        $post->update(['status' => 'archived']);

        return response()->json(['data' => $post]);
    }

    public function explore()
    {
        $posts = Post::with(['user.profile', 'media', 'hashtags'])
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->latest('published_at')
            ->cursorPaginate(24);

        return response()->json($posts);
    }

    public function search(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        if ($query === '') {
            return response()->json(['users' => [], 'posts' => [], 'hashtags' => []]);
        }

        $users = User::with('profile')
            ->whereHas('profile', function ($profileQuery) use ($query): void {
                $profileQuery->where('username', 'like', "%{$query}%")
                    ->orWhere('display_name', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $hashtags = Hashtag::where('name', 'like', '%'.Str::lower(ltrim($query, '#')).'%')
            ->orderByDesc('posts_count')
            ->limit(10)
            ->get();

        $posts = Post::with(['user.profile', 'media'])
            ->where('status', 'published')
            ->where('visibility', 'public')
            ->where('caption', 'like', "%{$query}%")
            ->latest('published_at')
            ->limit(20)
            ->get();

        return response()->json([
            'users' => $users,
            'hashtags' => $hashtags,
            'posts' => $posts,
        ]);
    }
}
