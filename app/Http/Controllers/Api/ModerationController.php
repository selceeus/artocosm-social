<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function report(Request $request)
    {
        $validated = $request->validate([
            'reportable_type' => ['required', 'in:post,comment,user'],
            'reportable_id' => ['required', 'integer'],
            'reported_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:100'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $typeMap = [
            'post' => Post::class,
            'comment' => Comment::class,
            'user' => User::class,
        ];

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $validated['reported_user_id'] ?? null,
            'reportable_type' => $typeMap[$validated['reportable_type']],
            'reportable_id' => $validated['reportable_id'],
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
        ]);

        return response()->json(['data' => $report], 201);
    }

    public function block(Request $request, string $user)
    {
        $target = User::where('ulid', $user)->firstOrFail();
        abort_if($request->user()->is($target), 403);
        Block::firstOrCreate([
            'blocker_id' => $request->user()->id,
            'blocked_id' => $target->id,
        ]);

        return response()->json(['blocked' => true]);
    }

    public function unblock(Request $request, string $user)
    {
        $target = User::where('ulid', $user)->firstOrFail();
        Block::where('blocker_id', $request->user()->id)
            ->where('blocked_id', $target->id)
            ->delete();

        return response()->json(['blocked' => false]);
    }
}
