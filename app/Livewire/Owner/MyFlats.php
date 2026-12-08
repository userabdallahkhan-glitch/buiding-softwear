<?php

namespace App\Livewire\Owner;

use App\Models\Flat;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MyFlats extends Component
{
    public function render()
    {
        $flats = Flat::query()
            ->with(['block', 'activeTenant.user'])
            ->whereHas('owners', function ($query) {
                $query->where('user_id', Auth::id())
                    ->whereNull('ownership_end');
            })
            ->orderBy('block_id')
            ->orderBy('flat_no')
            ->get();

        return view('livewire.owner.my-flats', [
            'flats' => $flats,
        ]);
    }
}
