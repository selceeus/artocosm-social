<?php

namespace App\Http\Controllers;

use App\Models\PostMedia;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostMediaController extends Controller
{
    public function __invoke(string $filename): StreamedResponse
    {
        $media = PostMedia::query()
            ->with('post.user.profile')
            ->where('storage_path', 'posts/'.$filename)
            ->firstOrFail();

        abort_if($media->post === null || Gate::denies('view', $media->post), 404);
        abort_unless(Storage::disk('local')->exists($media->storage_path), 404);

        return Storage::disk('local')->response($media->storage_path, null, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
