<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Messages from the website's contact page. */
class MessageController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->string('status')->value(), ['new', 'read'], true) ? $request->string('status')->value() : 'all';
        $search = $request->string('search')->trim()->value();

        $messages = ContactMessage::query()
            ->when($status === 'new', fn (Builder $q) => $q->whereNull('read_at'))
            ->when($status === 'read', fn (Builder $q) => $q->whereNotNull('read_at'))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%")))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ContactMessage $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'topic' => $m->topic,
                'message' => $m->message,
                'locale' => $m->locale,
                'read' => $m->read_at !== null,
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return Inertia::render('messages', [
            'messages' => $messages,
            'counts' => [
                'all' => ContactMessage::count(),
                'new' => ContactMessage::whereNull('read_at')->count(),
                'read' => ContactMessage::whereNotNull('read_at')->count(),
            ],
            'filters' => ['status' => $status, 'search' => $search ?: null],
        ]);
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $message->update(['read_at' => $request->boolean('read') ? ($message->read_at ?? now()) : null]);

        return back();
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back();
    }
}
