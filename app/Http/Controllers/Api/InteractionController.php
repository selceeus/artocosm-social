<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Notification;
use App\Models\Post;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    public function like(Request $request, string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        $like = Like::firstOrCreate(['user_id' => $request->user()->id, 'post_id' => $postModel->id]);
        if ($like->wasRecentlyCreated) {
            $postModel->increment('likes_count');
        }

        if (! $request->user()->is($postModel->user)) {
            Notification::firstOrCreate([
                'recipient_id' => $postModel->user_id,
                'actor_id' => $request->user()->id,
                'type' => 'like',
                'notifiable_type' => Post::class,
                'notifiable_id' => $postModel->id,
            ]);
        }

        return response()->json(['liked' => true, 'likes_count' => $postModel->likes_count]);
    }

    public function unlike(Request $request, string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        $deleted = Like::where('user_id', $request->user()->id)
            ->where('post_id', $postModel->id)
            ->delete();
        if ($deleted) {
            $postModel->decrement('likes_count');
        }

        return response()->json(['liked' => false, 'likes_count' => max(0, $postModel->likes_count)]);
    }

    public function bookmark(Request $request, string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        Bookmark::firstOrCreate(['user_id' => $request->user()->id, 'post_id' => $postModel->id]);

        return response()->json(['bookmarked' => true]);
    }

    public function unbookmark(Request $request, string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        Bookmark::where('user_id', $request->user()->id)
            ->where('post_id', $postModel->id)
            ->delete();

        return response()->json(['bookmarked' => false]);
    }

    public function comments(string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        $comments = $postModel->comments()
            ->with(['user.profile', 'replies.user.profile'])
            ->whereNull('parent_id')
            ->latest()
            ->paginate(20);

        return response()->json($comments);
    }

    public function comment(Request $request, string $post)
    {
        $postModel = Post::where('ulid', $post)->firstOrFail();
        abort_unless($postModel->comments_enabled, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        $comment = $postModel->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'body' => $validated['body'],
        ]);
        $postModel->increment('comments_count');

        if (! $request->user()->is($postModel->user)) {
            Notification::create([
                'recipient_id' => $postModel->user_id,
                'actor_id' => $request->user()->id,
                'type' => $comment->parent_id ? 'reply' : 'comment',
                'notifiable_type' => Comment::class,
                'notifiable_id' => $comment->id,
            ]);
        }

        $comment->load('user.profile');

        return response()->json(['data' => $comment], 201);
    }
}
