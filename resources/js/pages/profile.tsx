import ArtocosmLayout from '@/layouts/artocosm-layout';
import { api } from '@/lib/api';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type ProfileProps = {
    username: string;
};

type ProfileData = {
    profile: {
        username: string;
        display_name: string;
        bio: string | null;
        location: string | null;
        is_private: boolean;
        user: { ulid: string };
    };
    followers_count: number;
    following_count: number;
    posts_count: number;
    posts: Array<{ ulid: string; media: Array<{ storage_path: string; alt_text: string | null }> }>;
};

export default function Profile({ username }: ProfileProps) {
    const [data, setData] = useState<ProfileData | null>(null);
    const [error, setError] = useState('');
    const [status, setStatus] = useState('');
    const [following, setFollowing] = useState(false);

    useEffect(() => {
        api<{ data: ProfileData }>(`/users/${username}`)
            .then((response) => setData(response.data))
            .catch((reason) => setError(reason instanceof Error ? reason.message : 'Could not load profile'));
    }, [username]);

    async function toggleFollow() {
        if (!data) return;
        const method = following ? 'DELETE' : 'POST';
        const result = await api<{ message?: string }>(
            `/users/${data.profile.user.ulid}/follow`,
            { method },
        );
        setFollowing(!following);
        setStatus(result.message ?? (following ? 'Unfollowed' : 'Following'));
    }

    return (
        <ArtocosmLayout>
            <Head title={data ? `${data.profile.display_name} - Artocosm` : 'Profile - Artocosm'} />
            <div className="mx-auto max-w-5xl px-4 py-8">
                {error ? <p role="alert" className="text-red-700">{error}</p> : null}
                {data ? (
                    <>
                        <header className="grid gap-6 border-b border-stone-200 pb-8 sm:grid-cols-[120px_1fr]">
                            <div className="flex size-28 items-center justify-center rounded-full bg-stone-950 text-3xl font-black text-white" aria-hidden="true">
                                {data.profile.display_name.slice(0, 1)}
                            </div>
                            <div>
                                <div className="flex flex-wrap items-center gap-3">
                                    <h1 className="text-2xl font-black">{data.profile.display_name}</h1>
                                    <button
                                        type="button"
                                        onClick={() => void toggleFollow()}
                                        className="min-h-11 rounded-md border border-stone-300 px-4 text-sm font-bold hover:bg-stone-100"
                                    >
                                        {following ? 'Following' : 'Follow'}
                                    </button>
                                </div>
                                <p className="mt-1 text-sm text-stone-600">@{data.profile.username}</p>
                                {data.profile.bio ? <p className="mt-4 max-w-xl text-sm">{data.profile.bio}</p> : null}
                                {data.profile.location ? <p className="mt-2 text-sm text-stone-600">{data.profile.location}</p> : null}
                                <dl className="mt-5 flex gap-6 text-sm">
                                    <div><dt className="text-stone-600">Posts</dt><dd className="font-bold">{data.posts_count}</dd></div>
                                    <div><dt className="text-stone-600">Followers</dt><dd className="font-bold">{data.followers_count}</dd></div>
                                    <div><dt className="text-stone-600">Following</dt><dd className="font-bold">{data.following_count}</dd></div>
                                </dl>
                                <p role="status" aria-live="polite" className="sr-only">{status}</p>
                            </div>
                        </header>
                        {data.posts.length ? (
                            <div className="mt-6 grid grid-cols-3 gap-1 sm:gap-3">
                                {data.posts.map((post) => (
                                    <article key={post.ulid} className="aspect-square overflow-hidden bg-stone-200">
                                        {post.media[0] ? (
                                            <img
                                                src={`/storage/${post.media[0].storage_path}`}
                                                alt={post.media[0].alt_text ?? `Post on ${data.profile.display_name}'s profile`}
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <div className="flex size-full items-center justify-center text-xs text-stone-700">Visual study</div>
                                        )}
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <p className="mt-8 rounded-lg border border-stone-200 p-8 text-center text-sm text-stone-600">
                                {data.profile.is_private ? 'This account is private.' : 'No posts yet.'}
                            </p>
                        )}
                    </>
                ) : (
                    <p className="text-sm text-stone-600">Loading profile...</p>
                )}
            </div>
        </ArtocosmLayout>
    );
}

