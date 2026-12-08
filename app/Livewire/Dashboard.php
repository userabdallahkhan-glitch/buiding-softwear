<?php

namespace App\Livewire;

use App\Enums\OccupancyStatus;
use App\Models\Flat;
use App\Models\Society;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $user = Auth::user();
        $society = Society::current();

        $flatStats = Cache::remember('dashboard.flat_stats', 60, fn () => [
            'total' => Flat::query()->count(),
            'owner_occupied' => Flat::query()->where('occupancy_status', OccupancyStatus::OwnerOccupied)->count(),
            'tenant_occupied' => Flat::query()->where('occupancy_status', OccupancyStatus::TenantOccupied)->count(),
            'vacant' => Flat::query()->where('occupancy_status', OccupancyStatus::Vacant)->count(),
        ]);

        return view('livewire.dashboard', [
            'user' => $user,
            'society' => $society,
            'flatStats' => $flatStats,
            'roles' => $user->getRoleNames(),
        ]);
    }
}
