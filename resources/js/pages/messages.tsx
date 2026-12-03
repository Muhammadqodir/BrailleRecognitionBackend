import { Head, Link, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Mail, MailCheck, MailOpen, Reply, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { TableSearch } from '@/components/data-table/table-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DashboardLayout } from '@/layouts/dashboard-layout';
import { cn } from '@/lib/utils';
import type { Paginated, SharedProps } from '@/types';

type Status = 'all' | 'new' | 'read';

interface Message {
    id: number;
    name: string;
    email: string;
    topic: string;
    message: string;
    locale: string;
    read: boolean;
    created_at: string;
}

interface MessagesProps {
    messages: Paginated<Message>;
    counts: Record<Status, number>;
    filters: { status: Status; search: string | null };
}

// Topic codes from App\Models\ContactMessage::TOPICS, as the English contact form words them.
const TOPICS: Record<string, string> = {
    question: 'Question about the app',
    problem: 'Problem with a scan or the app',
    billing: 'Subscription or payment',
    schools: 'Schools and organisations',
    press: 'Press and partnerships',
    other: 'Something else',
};

const LANGUAGES: Record<string, string> = { en: 'English', es: 'Spanish', fr: 'French', pt: 'Portuguese', de: 'German', it: 'Italian', pl: 'Polish', ru: 'Russian' };

const when = (iso: string) => new Date(iso).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

export default function Messages({ messages, counts, filters }: MessagesProps) {
    const { routes } = usePage<SharedProps>().props;
    const [deleting, setDeleting] = useState<Message | null>(null);

    const navigate = (overrides: Partial<MessagesProps['filters']>) =>
        router.get(routes.messages, { ...filters, ...overrides }, { preserveState: true, preserveScroll: true, replace: true });

    const setRead = (message: Message, read: boolean) => router.patch(`${routes.messages}/${message.id}`, { read }, { preserveScroll: true });

    const reply = (message: Message) => {
        if (!message.read) setRead(message, true);
        const subject = encodeURIComponent('Re: your message to Braille Translator & Scanner');
        const quoted = encodeURIComponent(`\n\n---\n${message.name} wrote:\n${message.message}`);
        window.location.href = `mailto:${message.email}?subject=${subject}&body=${quoted}`;
    };

    const tabs: { value: Status; label: string }[] = [
        { value: 'new', label: 'New' },
        { value: 'read', label: 'Read' },
        { value: 'all', label: 'All' },
    ];

    return (
        <DashboardLayout
            title="Messages"
            description="Sent from the contact page on the website"
            actions={<TableSearch search={filters.search} placeholder="Search name, email or text…" label="Search messages" onSearchChange={(search) => navigate({ search: search || null })} />}
            toolbar={
                <div className="flex items-center gap-1">
                    {tabs.map((tab) => (
                        <Button
                            key={tab.value}
                            size="sm"
                            variant={filters.status === tab.value ? 'secondary' : 'ghost'}
                            className="h-7 gap-1.5"
                            onClick={() => navigate({ status: tab.value })}
                        >
                            {tab.label}
                            <span className="text-xs text-muted-foreground tabular-nums">{counts[tab.value]}</span>
                        </Button>
                    ))}
                </div>
            }
        >
            <Head title="Messages" />

            {messages.data.length === 0 ? (
                <Card className="items-center gap-2 p-10 text-center text-sm text-muted-foreground">
                    <Mail className="size-6" />
                    {filters.status === 'new' && !filters.search ? 'No new messages.' : 'No messages match.'}
                </Card>
            ) : (
                <div className="grid max-w-4xl gap-3">
                    {messages.data.map((message) => (
                        <Card key={message.id} className={cn('gap-3 p-5', !message.read && 'border-l-4 border-l-primary')}>
                            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className={cn('text-sm', message.read ? 'font-medium' : 'font-semibold')}>{message.name}</span>
                                        <a href={`mailto:${message.email}`} className="text-sm break-all text-muted-foreground hover:text-foreground">
                                            {message.email}
                                        </a>
                                    </div>
                                    <div className="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <Badge variant="secondary">{TOPICS[message.topic] ?? message.topic}</Badge>
                                        <Badge variant="outline">{LANGUAGES[message.locale] ?? message.locale}</Badge>
                                        {!message.read && <Badge>New</Badge>}
                                    </div>
                                </div>
                                <time className="text-xs whitespace-nowrap text-muted-foreground">{when(message.created_at)}</time>
                            </div>

                            <p className="text-sm leading-relaxed break-words whitespace-pre-wrap">{message.message}</p>

                            <div className="flex flex-wrap gap-2">
                                <Button size="sm" onClick={() => reply(message)}>
                                    <Reply className="size-4" />
                                    Reply
                                </Button>
                                <Button size="sm" variant="outline" onClick={() => setRead(message, !message.read)}>
                                    {message.read ? <MailOpen className="size-4" /> : <MailCheck className="size-4" />}
                                    {message.read ? 'Mark as new' : 'Mark as read'}
                                </Button>
                                <Button size="sm" variant="ghost" className="ml-auto" aria-label="Delete message" onClick={() => setDeleting(message)}>
                                    <Trash2 className="size-4" />
                                </Button>
                            </div>
                        </Card>
                    ))}

                    {messages.last_page > 1 && (
                        <div className="flex items-center justify-between pt-1 text-xs text-muted-foreground">
                            <span>
                                {messages.from}–{messages.to} of {messages.total}
                            </span>
                            <div className="flex gap-2">
                                <Button variant="outline" size="icon-sm" disabled={!messages.prev_page_url} asChild={!!messages.prev_page_url} aria-label="Previous page">
                                    {messages.prev_page_url ? (
                                        <Link href={messages.prev_page_url} preserveScroll>
                                            <ChevronLeft />
                                        </Link>
                                    ) : (
                                        <ChevronLeft />
                                    )}
                                </Button>
                                <Button variant="outline" size="icon-sm" disabled={!messages.next_page_url} asChild={!!messages.next_page_url} aria-label="Next page">
                                    {messages.next_page_url ? (
                                        <Link href={messages.next_page_url} preserveScroll>
                                            <ChevronRight />
                                        </Link>
                                    ) : (
                                        <ChevronRight />
                                    )}
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
            )}

            <Dialog open={deleting !== null} onOpenChange={(open) => !open && setDeleting(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete this message?</DialogTitle>
                        <DialogDescription>The message from {deleting?.name} will be deleted for good.</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDeleting(null)}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => deleting && router.delete(`${routes.messages}/${deleting.id}`, { preserveScroll: true, onSuccess: () => setDeleting(null) })}
                        >
                            Delete
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </DashboardLayout>
    );
}
