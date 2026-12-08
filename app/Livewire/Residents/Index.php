<?php

namespace App\Livewire\Residents;

use App\Models\Society;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function toggleActive(int $userId): void
    {
        abort_unless(Auth::user()->can('residents.manage'), 403);

        if ($userId === Auth::id()) {
            $this->addError('directory', __('You cannot deactivate your own account.'));

            return;
        }

        $user = User::query()->findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);

        session()->flash('status', __('Account status updated.'));
    }

    public function resendInvite(int $userId): void
    {
        abort_unless(Auth::user()->can('residents.manage'), 403);

        $user = User::query()->findOrFail($userId);
        $societyName = Society::current()?->name ?? config('app.name');
        $user->notify(new AccountInviteNotification($societyName));

        session()->flash('status', __('Invite link sent to :email.', ['email' => $user->email]));
    }

    public function render()
    {
        $users = User::query()
            ->with(['roles', 'ownerships.flat.block', 'tenancies.flat.block'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->role($this->roleFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === 'active'))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.residents.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ]);
    }
}
