import { Head, router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, ImageOff, LoaderCircle, Pencil, Plus, Trash2, Upload } from 'lucide-react';
import { type FormEventHandler, useEffect, useMemo, useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { DashboardLayout } from '@/layouts/dashboard-layout';
import type { SharedProps } from '@/types';

type Titles = Record<string, string | null>;

interface Story {
    id: number;
    title: Titles;
    url: string | null;
    image: string | null;
    source: string | null;
    published_on: string;
    is_published: boolean;
}

interface Locale {
    code: string;
    name: string;
}

interface StoriesProps {
    stories: Story[];
    locales: Locale[];
    homeUrl: string;
    shown: number;
}

type StoryForm = {
    title: Titles;
    url: string;
    source: string;
    published_on: string;
    is_published: boolean;
    image: File | null;
    remove_image: boolean;
};

const formatDate = (date: string) => new Date(`${date}T00:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
const host = (url: string) => {
    try {
        return new URL(url).host.replace(/^www\./, '');
    } catch {
        return url;
    }
};

/** The card picture as the home page draws it: the image, or the source name on the brand gradient. */
function StoryImage({ image, source, className }: { image: string | null; source: string | null; className?: string }) {
    if (image) {
        return <div className={`bg-muted bg-cover bg-center ${className ?? ''}`} style={{ backgroundImage: `url("${image}")` }} />;
    }

    return (
        <div className={`grid place-items-center bg-gradient-to-br from-[#11B1EE] to-[#0A6C9C] p-3 text-center text-lg font-extrabold tracking-tight text-white ${className ?? ''}`}>
            {source || 'No image'}
        </div>
    );
}

export default function Stories({ stories, locales, homeUrl, shown }: StoriesProps) {
    const { routes } = usePage<SharedProps>().props;
    const [editing, setEditing] = useState<Story | 'new' | null>(null);
    const [deleting, setDeleting] = useState<Story | null>(null);

    // The home page shows the newest published stories; mark those so it's clear what visitors see.
    const onHome = useMemo(() => new Set(stories.filter((s) => s.is_published).slice(0, shown).map((s) => s.id)), [stories, shown]);

    const setPublished = (story: Story, value: boolean) =>
        router.patch(`${routes.stories}/${story.id}/publish`, { is_published: value }, { preserveScroll: true });

    return (
        <DashboardLayout
            title="Stories"
            description={`"Stories and updates" on the website's home page (newest ${shown} published are shown)`}
            actions={
                <div className="flex items-center gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <a href={homeUrl} target="_blank" rel="noreferrer">
                            <ExternalLink className="size-4" />
                            <span className="hidden sm:inline">View on site</span>
                        </a>
                    </Button>
                    <Button size="sm" onClick={() => setEditing('new')}>
                        <Plus className="size-4" />
                        New story
                    </Button>
                </div>
            }
        >
            <Head title="Stories" />

            {stories.length === 0 ? (
                <Card className="items-center p-10 text-center text-sm text-muted-foreground">No stories yet. Add the first one with “New story”.</Card>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {stories.map((story) => {
                        const filled = locales.filter((l) => (story.title[l.code] ?? '').trim() !== '').length;

                        return (
                            <Card key={story.id} className={`gap-0 overflow-hidden p-0 ${story.is_published ? '' : 'opacity-60'}`}>
                                <StoryImage image={story.image} source={story.source} className="aspect-[16/10]" />
                                <div className="flex flex-1 flex-col gap-2 p-4">
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        <span className="text-xs text-muted-foreground">{formatDate(story.published_on)}</span>
                                        {onHome.has(story.id) && <Badge variant="secondary">On home page</Badge>}
                                        {!story.is_published && <Badge variant="outline">Hidden</Badge>}
                                    </div>
                                    <h3 className="text-sm leading-snug font-semibold">{story.title.en}</h3>
                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                        <span title="Titles written in the site's languages; empty ones show English">
                                            {filled}/{locales.length} languages
                                        </span>
                                        {story.url && (
                                            <a href={story.url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 hover:text-foreground">
                                                {host(story.url)}
                                                <ExternalLink className="size-3" />
                                            </a>
                                        )}
                                    </div>
                                    <div className="mt-auto flex items-center justify-between gap-2 pt-3">
                                        <label className="flex cursor-pointer items-center gap-2 text-xs">
                                            <Checkbox checked={story.is_published} onCheckedChange={(v) => setPublished(story, v === true)} />
                                            Published
                                        </label>
                                        <div className="flex gap-1">
                                            <Button variant="ghost" size="icon-sm" aria-label="Edit story" onClick={() => setEditing(story)}>
                                                <Pencil />
                                            </Button>
                                            <Button variant="ghost" size="icon-sm" aria-label="Delete story" onClick={() => setDeleting(story)}>
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </Card>
                        );
                    })}
                </div>
            )}

            <StoryEditor story={editing} locales={locales} onClose={() => setEditing(null)} />

            <Dialog open={deleting !== null} onOpenChange={(open) => !open && setDeleting(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Delete this story?</DialogTitle>
                        <DialogDescription>“{deleting?.title.en}” will be removed from the website. This can’t be undone; to take it off the site for now, untick Published instead.</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDeleting(null)}>
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => deleting && router.delete(`${routes.stories}/${deleting.id}`, { preserveScroll: true, onSuccess: () => setDeleting(null) })}
                        >
                            Delete
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </DashboardLayout>
    );
}

function StoryEditor({ story, locales, onClose }: { story: Story | 'new' | null; locales: Locale[]; onClose: () => void }) {
    const { routes } = usePage<SharedProps>().props;
    const existing = story !== null && story !== 'new' ? story : null;

    const blank = (): StoryForm => ({
        title: Object.fromEntries(locales.map((l) => [l.code, existing?.title[l.code] ?? ''])),
        url: existing?.url ?? '',
        source: existing?.source ?? '',
        published_on: existing?.published_on ?? new Date().toISOString().slice(0, 10),
        is_published: existing?.is_published ?? true,
        image: null,
        remove_image: false,
    });

    const form = useForm<StoryForm>(blank());
    const [preview, setPreview] = useState<string | null>(null);

    // Start from the chosen story each time the editor opens.
    useEffect(() => {
        if (story !== null) {
            form.setDefaults(blank());
            form.reset();
            form.clearErrors();
            setPreview(null);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [story]);

    useEffect(() => () => void (preview && URL.revokeObjectURL(preview)), [preview]);

    const shownImage = preview ?? (form.data.remove_image ? null : (existing?.image ?? null));
    const errors = form.errors as Record<string, string | undefined>;

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        const options = { forceFormData: true, preserveScroll: true, onSuccess: onClose };
        if (existing) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(`${routes.stories}/${existing.id}`, options);
        } else {
            form.transform((data) => data);
            form.post(routes.stories, options);
        }
    };

    return (
        <Dialog open={story !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl lg:p-6">
                <DialogHeader>
                    <DialogTitle>{existing ? 'Edit story' : 'New story'}</DialogTitle>
                    <DialogDescription>A card in “Stories and updates” on the home page. It links to the article, award page or post.</DialogDescription>
                </DialogHeader>

                <form className="grid gap-5" onSubmit={submit}>
                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_200px]">
                        <div className="grid content-start gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="story-url">Link</Label>
                                <Input id="story-url" type="url" placeholder="https://…" value={form.data.url} onChange={(e) => form.setData('url', e.target.value)} />
                                {errors.url && <p className="text-sm text-destructive">{errors.url}</p>}
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="story-date">Date</Label>
                                    <Input id="story-date" type="date" required value={form.data.published_on} onChange={(e) => form.setData('published_on', e.target.value)} />
                                    {errors.published_on && <p className="text-sm text-destructive">{errors.published_on}</p>}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="story-source">Source</Label>
                                    <Input id="story-source" placeholder="e.g. Astana Hub" maxLength={80} value={form.data.source} onChange={(e) => form.setData('source', e.target.value)} />
                                </div>
                            </div>
                            <p className="-mt-2 text-xs text-muted-foreground">Without an image, the card shows the source name on the brand gradient.</p>
                        </div>

                        <div className="grid content-start gap-2">
                            <Label>Image</Label>
                            <StoryImage image={shownImage} source={form.data.source || null} className="aspect-[16/10] rounded-lg" />
                            <div className="flex gap-2">
                                <Button type="button" variant="outline" size="sm" className="flex-1" asChild>
                                    <label className="cursor-pointer">
                                        <Upload className="size-4" />
                                        {shownImage ? 'Replace' : 'Upload'}
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="sr-only"
                                            onChange={(e) => {
                                                const file = e.target.files?.[0] ?? null;
                                                form.setData((d) => ({ ...d, image: file, remove_image: false }));
                                                setPreview(file ? URL.createObjectURL(file) : null);
                                                e.target.value = '';
                                            }}
                                        />
                                    </label>
                                </Button>
                                {shownImage && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        aria-label="Remove image"
                                        onClick={() => {
                                            form.setData((d) => ({ ...d, image: null, remove_image: true }));
                                            setPreview(null);
                                        }}
                                    >
                                        <ImageOff className="size-4" />
                                    </Button>
                                )}
                            </div>
                            <p className="text-xs text-muted-foreground">JPG, PNG or WebP, up to 4 MB. Wide (16:10) works best.</p>
                            {errors.image && <p className="text-sm text-destructive">{errors.image}</p>}
                        </div>
                    </div>

                    <div className="grid gap-3">
                        <div>
                            <Label>Title</Label>
                            <p className="mt-1 text-xs text-muted-foreground">English is required. Languages left empty show the English title.</p>
                        </div>
                        {locales.map((locale) => (
                            <div key={locale.code} className="grid items-center gap-1.5 sm:grid-cols-[110px_minmax(0,1fr)] sm:gap-3">
                                <Label htmlFor={`story-title-${locale.code}`} className="text-xs text-muted-foreground">
                                    {locale.name}
                                    {locale.code === 'en' && ' *'}
                                </Label>
                                <Input
                                    id={`story-title-${locale.code}`}
                                    lang={locale.code}
                                    required={locale.code === 'en'}
                                    maxLength={200}
                                    placeholder={locale.code === 'en' ? 'We won …' : (form.data.title.en ?? '')}
                                    value={form.data.title[locale.code] ?? ''}
                                    onChange={(e) => form.setData('title', { ...form.data.title, [locale.code]: e.target.value })}
                                />
                                {errors[`title.${locale.code}`] && <p className="text-sm text-destructive sm:col-start-2">{errors[`title.${locale.code}`]}</p>}
                            </div>
                        ))}
                    </div>

                    <label className="flex cursor-pointer items-center gap-2 text-sm">
                        <Checkbox checked={form.data.is_published} onCheckedChange={(v) => form.setData('is_published', v === true)} />
                        Published (shown on the website)
                    </label>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={onClose}>
                            Cancel
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <LoaderCircle className="size-4 animate-spin" />}
                            {existing ? 'Save changes' : 'Add story'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
