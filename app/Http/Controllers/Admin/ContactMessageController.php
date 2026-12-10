<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:unread,read,handled', 'q' => 'nullable|string|max:100']);
        $messages = ContactMessage::query()
            ->when($request->status === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($request->status === 'read', fn ($q) => $q->whereNotNull('read_at')->whereNull('handled_at'))
            ->when($request->status === 'handled', fn ($q) => $q->whereNotNull('handled_at'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('subject', 'like', "%$s%")))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.contact-messages.index', ['messages' => $messages, 'unread' => ContactMessage::unread()->count()]);
    }

    public function show(ContactMessage $contactMessage)
    {
        if (! $contactMessage->read_at) {
            $contactMessage->forceFill(['read_at' => now()])->save();
        }

        return view('admin.contact-messages.show', ['message' => $contactMessage]);
    }

    public function unread(ContactMessage $contactMessage)
    {
        $contactMessage->forceFill(['read_at' => null])->save();

        return redirect()->route('admin.contact-messages.index')->with('success', 'Marked as unread.');
    }

    public function handled(ContactMessage $contactMessage)
    {
        $contactMessage->forceFill(['handled_at' => $contactMessage->handled_at ? null : now(), 'read_at' => $contactMessage->read_at ?? now()])->save();

        return back()->with('success', $contactMessage->handled_at ? 'Marked as handled.' : 'Reopened.');
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $contactMessage->delete();

        return redirect()->route('admin.contact-messages.index')->with('success', 'Message deleted.');
    }
}
