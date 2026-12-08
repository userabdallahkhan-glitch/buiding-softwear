<?php

namespace App\Livewire\Notices;

use App\Models\Notice;
use App\Models\User;
use App\Notifications\NoticePublishedNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $title = '';

    public string $body = '';

    public bool $isPinned = false;

    public bool $notifyResidents = false;

    public function createNotice(): void
    {
        abort_unless(Auth::user()->can('notices.manage'), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'isPinned' => ['boolean'],
        ]);

        $notice = Notice::query()->create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'is_pinned' => (bool) $validated['isPinned'],
            'posted_by' => Auth::id(),
            'published_at' => now(),
        ]);

        if ($this->notifyResidents) {
            $residents = User::query()->where('is_active', true)->role(['Owner', 'Tenant'])->get();
            Notification::send($residents, new NoticePublishedNotification($notice));
        }

        $this->reset(['title', 'body', 'isPinned', 'notifyResidents']);
        session()->flash('status', __('Notice published.'));
    }

    public function deleteNotice(int $id): void
    {
        abort_unless(Auth::user()->can('notices.manage'), 403);
        Notice::query()->findOrFail($id)->delete();
        session()->flash('status', __('Notice removed.'));
    }

    public function render()
    {
        $notices = Notice::query()
            ->with('author')
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(10);

        return view('livewire.notices.index', [
            'notices' => $notices,
            'canManage' => Auth::user()->can('notices.manage'),
        ]);
    }
}
