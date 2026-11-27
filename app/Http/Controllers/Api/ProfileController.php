<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(string $username)
    {
        $profile = Profile::with('user')->where('username', $username)->firstOrFail();
        $user = $profile->user;
        $posts = $profile->is_private
            ? collect()
            : $user->posts()->where('status', 'published')->with('media')->latest('published_at')->get();

        return response()->json([
            'data' => [
                'profile' => $profile,
                'followers_count' => $user->followers()->count(),
                'following_count' => $user->following()->count(),
                'posts_count' => $user->posts()->where('status', 'published')->count(),
                'posts' => $posts,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'max:30',
                Rule::unique('profiles', 'username')->ignore($request->user()->profile?->id),
            ],
            'display_name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'website' => ['nullable', 'url', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_private' => ['sometimes', 'boolean'],
        ]);

        $request->user()->profile()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json(['data' => $request->user()->profile()->first()]);
    }

    public function follow(Request $request, string $userId)
    {
        $target = User::where('ulid', $userId)->firstOrFail();
        abort_if($request->user()->is($target), 403);

        $private = (bool) optional($target->profile)->is_private;
        Follow::updateOrCreate(
            ['follower_id' => $request->user()->id, 'following_id' => $target->id],
            ['accepted_at' => $private ? null : now()]
        );

        return response()->json(['message' => $private ? 'Follow request sent' : 'Following']);
    }

    public function unfollow(Request $request, string $userId)
    {
        $target = User::where('ulid', $userId)->firstOrFail();
        Follow::where('follower_id', $request->user()->id)
            ->where('following_id', $target->id)
            ->delete();

        return response()->json(['message' => 'Unfollowed']);
    }

    public function followers(string $username)
    {
        $profile = Profile::where('username', $username)->firstOrFail();
        $followers = $profile->user->followers()->with('profile')->get();

        return response()->json(['data' => $followers]);
    }

    public function following(string $username)
    {
        $profile = Profile::where('username', $username)->firstOrFail();
        $following = $profile->user->following()->with('profile')->get();

        return response()->json(['data' => $following]);
    }
    //
}
