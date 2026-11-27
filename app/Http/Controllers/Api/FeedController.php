<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Post;
use Illuminate\Http\Request;

class FeedController extends Controller
{
    private function accessiblePosts(Request $request)
    {
        $blockedIds = $request->user()->following()->wherePivot('accepted_at', '!=', null)->pluck('users.id');

        return Post::with(['user.profile', 'media', 'hashtags'])
            ->where('status', 'published')
            ->whereDoesntHave('user.profile', fn ($query) => $query->where('is_private', true)
                ->whereNotIn('user_id', $request->user()->following()->wherePivot('accepted_at', '!=', null)->pluck('users.id')))
            ->whereDoesntHave('user', fn ($query) => $query->whereIn('id',
                Block::where('blocker_id', $request->user()->id)->pluck('blocked_id')
            ))
            ->latest('published_at');
    }

    public function following(Request $request)
    {
        $followingIds = $request->user()->following()->wherePivot('accepted_at', '!=', null)->pluck('users.id');

        $posts = Post::with(['user.profile', 'media', 'hashtags'])
            ->where('status', 'published')
            ->whereIn('user_id', $followingIds)
            ->latest('published_at')
            ->cursorPaginate(12);

        return response()->json($posts);
    }

    public function discover(Request $request)
    {
        $posts = $this->accessiblePosts($request)
            ->orderByDesc('likes_count')
            ->orderByDesc('published_at')
            ->cursorPaginate(12);

        return response()->json($posts);
    }

    public function latest(Request $request)
    {
        $posts = $this->accessiblePosts($request)
            ->latest('published_at')
            ->cursorPaginate(12);

        return response()->json($posts);
    }
    //
}
