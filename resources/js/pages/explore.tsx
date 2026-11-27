import ArtocosmLayout from '@/layouts/artocosm-layout';
import { api } from '@/lib/api';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Post = {
    ulid: string;
    media: Array<{ storage_path: string; alt_text: string | null }>;
    user: { profile?: { display_name: string } };
};

export default function Explore() {
    const [posts, setPosts] = useState<Post[]>([]);
    const [query, setQuery] = useState('');

    useEffect(() => {
        api<{ data: Post[] }>('/explore').then((response) => setPosts(response.data ?? []));
    }, []);

    async function search() {
        if (!query.trim()) {
            api<{ data: Post[] }>('/explore').then((response) => setPosts(response.data ?? []));
            return;
        }
        const result = await api<{ posts: Post[] }>(`/search?q=${encodeURIComponent(query)}`);
        setPosts(result.posts);
    }

    return (
        <ArtocosmLayout>
            <Head title="Explore - Artocosm" />
            <div className="mx-auto max-w-6xl px-4 py-8">
                <h1 className="text-2xl font-black">Explore</h1>
                <form
                    className="mt-6 flex max-w-xl gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        void search();
                    }}
                >
                    <label htmlFor="search" className="sr-only">Search posts and creators</label>
                    <input
                        id="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        className="min-h-11 flex-1 rounded-md border border-stone-400 bg-white px-3"
                        placeholder="Search creators or hashtags"
                    />
                    <button type="submit" className="min-h-11 rounded-md bg-stone-950 px-5 text-sm font-bold text-white">Search</button>
                </form>

                <div className="mt-8 columns-2 gap-3 md:columns-3 lg:columns-4">
                    {posts.map((post) => (
                        <article key={post.ulid} className="mb-3 break-inside-avoid overflow-hidden rounded-lg bg-stone-200">
                            {post.media[0] ? (
                                <img
                                    src={`/storage/${post.media[0].storage_path}`}
                                    alt={post.media[0].alt_text ?? `Post by ${post.user.profile?.display_name ?? 'creator'}`}
                                    className="w-full"
                                />
                            ) : (
                                <div className="flex aspect-square items-center justify-center text-sm text-stone-700">Visual study</div>
                            )}
                        </article>
                    ))}
                </div>
            </div>
        </ArtocosmLayout>
    );
}
