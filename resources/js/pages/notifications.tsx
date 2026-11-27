import ArtocosmLayout from '@/layouts/artocosm-layout';
import { api } from '@/lib/api';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Notification = {
    id: number;
    type: string;
    read_at: string | null;
    actor: { profile?: { username: string; display_name: string } };
};

export default function Notifications() {
    const [notifications, setNotifications] = useState<Notification[]>([]);

    useEffect(() => {
        api<{ data: Notification[] }>('/notifications').then((response) =>
            setNotifications(response.data ?? []),
        );
    }, []);

    async function markAllRead() {
        await api<{ message: string }>('/notifications/read-all', { method: 'POST' });
        setNotifications((current) => current.map((item) => ({ ...item, read_at: new Date().toISOString() })));
    }

    return (
        <ArtocosmLayout>
            <Head title="Notifications - Artocosm" />
            <div className="mx-auto max-w-2xl px-4 py-8">
                <div className="flex items-center justify-between">
                    <h1 className="text-2xl font-black">Notifications</h1>
                    <button type="button" onClick={() => void markAllRead()} className="min-h-11 rounded-md px-3 text-sm font-semibold hover:bg-stone-100">
                        Mark all read
                    </button>
                </div>
                <div className="mt-6 overflow-hidden rounded-xl border border-stone-200 bg-white">
                    {notifications.length === 0 ? (
                        <p className="p-6 text-sm text-stone-600">No notifications yet.</p>
                    ) : (
                        notifications.map((notification) => (
                            <article
                                key={notification.id}
                                className={`border-b border-stone-200 px-5 py-4 last:border-b-0 ${notification.read_at ? '' : 'bg-stone-100'}`}
                            >
                                <p className="text-sm">
                                    <strong>{notification.actor.profile?.display_name ?? 'A creator'}</strong>{' '}
                                    {notification.type === 'like' ? 'liked your post.' : 'interacted with your work.'}
                                </p>
                                {!notification.read_at ? (
                                    <span className="mt-1 block text-xs font-bold text-stone-700">Unread</span>
                                ) : null}
                            </article>
                        ))
                    )}
                </div>
            </div>
        </ArtocosmLayout>
    );
}
