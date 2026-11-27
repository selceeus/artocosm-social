import ArtocosmLayout from '@/layouts/artocosm-layout';
import { api } from '@/lib/api';
import { Head, router } from '@inertiajs/react';
import { Heart, MessageCircle, Bookmark } from 'lucide-react';
import { useEffect, useState } from 'react';

type Post = {
    ulid: string;
    caption: string | null;
    likes_count: number;
    comments_count: number;
    user: { profile?: { username: string; display_name: string } };
    media: Array<{ storage_path: string; alt_text: string | null }>;
};

export default function Feed() {
    const [posts, setPosts] = useState<Post[]>([]);
    const [error, setError] = useState('');
    const [status, setStatus] = useState('Loading feed');

    useEffect(() => {
        api<{ data: Post[] }>('/feed/following')
            .then((response) => {
                setPosts(response.data ?? []);
                setStatus(response.data?.length ? 'Feed loaded' : 'No posts yet');
            })
            .catch((reason) => {
                setError(reason instanceof Error ? reason.message : 'Could not load feed');
                setStatus('Could not load feed');
            });
    }, []);

    async function toggleLike(post: Post) {
        const result = await api<{ liked: boolean; likes_count: number }>(
            `/posts/${post.ulid}/like`,
            { method: 'POST' },
        );
        setPosts((current) =>
            current.map((item) =>
                item.ulid === post.ulid
                    ? { ...item, likes_count: result.likes_count }
                    : item,
            ),
        );
        setStatus(result.liked ? 'Post liked' : 'Post unliked');
    }

    return (
        <ArtocosmLayout>
            <Head title="Home - Artocosm" />
            <div className="mx-auto max-w-2xl px-4 py-8">
                <header className="mb-6">
                    <h1 className="text-2xl font-black">Following</h1>
                </header>
                <p role="status" aria-live="polite" className="sr-only">{status}</p>

                {error ? (
                    <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-4 text-red-900">
                        {error}
                    </div>
                ) : null}

                {posts.length === 0 && !error ? (
                    <div className="rounded-xl border border-stone-200 bg-white p-8 text-center">
                        <h2 className="text-lg font-bold">Your feed is quiet</h2>
                        <p className="mt-2 text-sm text-stone-600">Follow creators to see their work here.</p>
                    </div>
                ) : null}

                <div className="flex flex-col gap-6">
                    {posts.map((post) => (
                        <article key={post.ulid} className="overflow-hidden rounded-xl border border-stone-200 bg-white">
                            <header className="flex items-center px-4 py-3">
                                <button
                                    type="button"
                                    onClick={() => router.visit(`/@${post.user.profile?.username}`)}
                                    className="text-sm font-bold hover:underline"
                                >
                                    {post.user.profile?.display_name ?? 'Creator'}
                                </button>
                            </header>
                            {post.media[0] ? (
                                <img
                                    src={`/storage/${post.media[0].storage_path}`}
                                    alt={post.media[0].alt_text ?? `Post by ${post.user.profile?.display_name ?? 'creator'}`}
                                    className="aspect-square w-full object-cover"
                                />
                            ) : (
                                <div className="flex aspect-square items-center justify-center bg-stone-200 text-stone-700">
                                    <span>Visual study</span>
                                </div>
                            )}
                            <div className="flex items-center gap-2 px-4 py-3">
                                <button
                                    type="button"
                                    onClick={() => void toggleLike(post)}
                                    className="flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-semibold hover:bg-stone-100"
                                    aria-label={`Like post by ${post.user.profile?.display_name ?? 'creator'}, ${post.likes_count} likes`}
                                >
                                    <Heart aria-hidden="true" className="size-5" /> {post.likes_count}
                                </button>
                                <button
                                    type="button"
                                    className="flex min-h-11 items-center gap-2 rounded-md px-2 text-sm font-semibold hover:bg-stone-100"
                                    aria-label={`${post.comments_count} comments`}
                                >
                                    <MessageCircle aria-hidden="true" className="size-5" /> {post.comments_count}
                                </button>
                                <button type="button" className="ml-auto flex size-11 items-center justify-center rounded-md hover:bg-stone-100" aria-label="Save post">
                                    <Bookmark aria-hidden="true" className="size-5" />
                                </button>
                            </div>
                            {post.caption ? <p className="px-4 pb-4 text-sm">{post.caption}</p> : null}
                        </article>
                    ))}
                </div>
            </div>
        </ArtocosmLayout>
    );
}
