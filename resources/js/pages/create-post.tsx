import ArtocosmLayout from '@/layouts/artocosm-layout';
import { api } from '@/lib/api';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function CreatePost() {
    const [files, setFiles] = useState<File[]>([]);
    const [caption, setCaption] = useState('');
    const [visibility, setVisibility] = useState('public');
    const [error, setError] = useState('');
    const [status, setStatus] = useState('');

    async function submit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (files.length === 0) {
            setError('Choose at least one image or video.');
            return;
        }

        const form = new FormData();
        form.append('caption', caption);
        form.append('visibility', visibility);
        form.append('status', 'published');
        form.append('comments_enabled', '1');
        files.forEach((file) => form.append('media[]', file));

        setError('');
        setStatus('Publishing post');
        try {
            await api('/posts', { method: 'POST', body: form });
        } catch (reason) {
            setError(
                reason instanceof Error
                    ? reason.message
                    : 'Post could not be published.',
            );
            setStatus('Post not published');
            return;
        }

        setStatus('Post published');
        router.visit('/dashboard');
    }

    return (
        <ArtocosmLayout>
            <Head title="Create post - Artocosm" />
            <div className="mx-auto max-w-3xl px-4 py-8">
                <h1 className="text-2xl font-black">Create post</h1>
                <form
                    onSubmit={submit}
                    className="mt-6 grid gap-6 rounded-xl border border-stone-200 bg-white p-6 md:grid-cols-2"
                >
                    <div>
                        <label htmlFor="media" className="font-semibold">
                            Photos or videos
                        </label>
                        <input
                            id="media"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                            multiple
                            required
                            onChange={(event) =>
                                setFiles(Array.from(event.target.files ?? []))
                            }
                            className="mt-2 block w-full rounded-md border border-stone-400 p-2"
                        />
                        {files.length ? (
                            <div className="mt-4 grid grid-cols-2 gap-2">
                                {files.map((file) => (
                                    <div
                                        key={file.name}
                                        className="rounded-md bg-stone-100 p-3 text-xs text-stone-700"
                                    >
                                        {file.name}
                                    </div>
                                ))}
                            </div>
                        ) : null}
                    </div>
                    <div className="flex flex-col gap-5">
                        <div>
                            <label htmlFor="caption" className="font-semibold">
                                Caption
                            </label>
                            <textarea
                                id="caption"
                                value={caption}
                                onChange={(event) =>
                                    setCaption(event.target.value)
                                }
                                maxLength={2200}
                                className="mt-2 min-h-32 w-full rounded-md border border-stone-400 p-3"
                            />
                        </div>
                        <div>
                            <label
                                htmlFor="visibility"
                                className="font-semibold"
                            >
                                Visibility
                            </label>
                            <select
                                id="visibility"
                                value={visibility}
                                onChange={(event) =>
                                    setVisibility(event.target.value)
                                }
                                className="mt-2 min-h-11 w-full rounded-md border border-stone-400 bg-white px-3"
                            >
                                <option value="public">Public</option>
                                <option value="followers">Followers</option>
                            </select>
                        </div>
                        {error ? (
                            <p
                                role="alert"
                                className="text-sm font-semibold text-red-700"
                            >
                                {error}
                            </p>
                        ) : null}
                        <p
                            role="status"
                            aria-live="polite"
                            className="text-sm text-stone-600"
                        >
                            {status}
                        </p>
                        <button
                            type="submit"
                            className="min-h-11 rounded-md bg-stone-950 px-5 text-sm font-bold text-white"
                        >
                            Publish post
                        </button>
                    </div>
                </form>
            </div>
        </ArtocosmLayout>
    );
}
