<?php

namespace App\Policies;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        if ($user?->id === $post->user_id) {
            return true;
        }

        if ($post->status !== 'published' || $post->user->profile === null) {
            return false;
        }

        if ($user && Block::query()
            ->where(function ($query) use ($user, $post): void {
                $query->where('blocker_id', $user->id)->where('blocked_id', $post->user_id);
            })
            ->orWhere(function ($query) use ($user, $post): void {
                $query->where('blocker_id', $post->user_id)->where('blocked_id', $user->id);
            })
            ->exists()) {
            return false;
        }

        if ($post->visibility === 'public' && ! $post->user->profile->is_private) {
            return true;
        }

        return $user !== null && Follow::query()
            ->where('follower_id', $user->id)
            ->where('following_id', $post->user_id)
            ->whereNotNull('accepted_at')
            ->exists();
    }
}
