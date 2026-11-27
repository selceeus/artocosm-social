import { Link, usePage } from '@inertiajs/react';
import { Compass, Heart, Home, PlusSquare, User } from 'lucide-react';
import { type ReactNode } from 'react';

export default function ArtocosmLayout({ children }: { children: ReactNode }) {
    const page = usePage();
    const auth = page.props.auth as
        | { user: { profile?: { username: string } } }
        | undefined;
    const username = auth?.user.profile?.username;

    return (
        <div className="min-h-screen bg-stone-50 text-stone-950">
            <a
                href="#main-content"
                className="fixed left-4 top-3 z-[100] -translate-y-16 rounded-md bg-stone-950 px-4 py-2 text-sm font-semibold text-white focus:translate-y-0"
            >
                Skip to main content
            </a>

            <aside className="fixed inset-y-0 left-0 hidden w-64 flex-col border-r border-stone-200 bg-white px-6 py-8 lg:flex">
                <Link href="/" className="text-xl font-black tracking-tight">
                    Artocosm
                </Link>
                <nav aria-label="Primary" className="mt-10 flex flex-col gap-2">
                    <Link href="/dashboard" className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold hover:bg-stone-100">
                        <Home aria-hidden="true" className="size-5" /> Home
                    </Link>
                    <Link href="/explore" className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold hover:bg-stone-100">
                        <Compass aria-hidden="true" className="size-5" /> Explore
                    </Link>
                    <Link href="/create" className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold hover:bg-stone-100">
                        <PlusSquare aria-hidden="true" className="size-5" /> Create
                    </Link>
                    <Link href="/notifications" className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold hover:bg-stone-100">
                        <Heart aria-hidden="true" className="size-5" /> Notifications
                    </Link>
                    {username ? (
                        <Link href={`/@${username}`} className="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold hover:bg-stone-100">
                            <User aria-hidden="true" className="size-5" /> Profile
                        </Link>
                    ) : null}
                </nav>
            </aside>

            <main id="main-content" tabIndex={-1} className="pb-20 lg:ml-64">
                {children}
            </main>

            <nav aria-label="Mobile" className="fixed inset-x-0 bottom-0 z-50 flex h-16 items-center justify-around border-t border-stone-200 bg-white lg:hidden">
                <Link href="/dashboard" aria-label="Home"><Home className="size-6" /></Link>
                <Link href="/explore" aria-label="Explore"><Compass className="size-6" /></Link>
                <Link href="/create" aria-label="Create post"><PlusSquare className="size-6" /></Link>
                <Link href="/notifications" aria-label="Notifications"><Heart className="size-6" /></Link>
                {username ? <Link href={`/@${username}`} aria-label="Profile"><User className="size-6" /></Link> : null}
            </nav>
        </div>
    );
}
