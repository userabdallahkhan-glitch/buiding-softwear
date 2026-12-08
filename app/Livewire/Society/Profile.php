<?php

namespace App\Livewire\Society;

use App\Models\Society;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Profile extends Component
{
    use WithFileUploads;

    public Society $society;

    public string $name = '';

    public string $reg_no = '';

    public string $address = '';

    public string $phone = '';

    public string $email = '';

    public string $upi_id = '';

    public string $currency = 'INR';

    public string $financial_year_start = '04-01';

    public int $billing_day = 1;

    public int $grace_days = 10;

    public float $late_fee_amount = 250;

    public $logo;

    public function mount(): void
    {
        $this->society = Society::current() ?? Society::query()->create([
            'name' => config('app.name', 'Society Manager'),
            'settings' => [
                'currency' => 'INR',
                'financial_year_start' => '04-01',
                'billing_day' => 1,
                'grace_days' => 10,
                'late_fee_amount' => 250,
            ],
        ]);

        $settings = $this->society->settings ?? [];

        $this->name = (string) $this->society->name;
        $this->reg_no = (string) ($this->society->reg_no ?? '');
        $this->address = (string) ($this->society->address ?? '');
        $this->phone = (string) ($this->society->phone ?? '');
        $this->email = (string) ($this->society->email ?? '');
        $this->upi_id = (string) ($this->society->upi_id ?? '');
        $this->currency = (string) ($settings['currency'] ?? 'INR');
        $this->financial_year_start = (string) ($settings['financial_year_start'] ?? '04-01');
        $this->billing_day = (int) ($settings['billing_day'] ?? 1);
        $this->grace_days = (int) ($settings['grace_days'] ?? 10);
        $this->late_fee_amount = (float) ($settings['late_fee_amount'] ?? 250);
    }

    public function save(): void
    {
        Gate::authorize('update', $this->society);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'reg_no' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'upi_id' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'financial_year_start' => ['required', 'string', 'max:10'],
            'billing_day' => ['required', 'integer', 'min:1', 'max:28'],
            'grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'late_fee_amount' => ['required', 'numeric', 'min:0'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $logoPath = $this->society->logo_path;
        if ($this->logo) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logo->store('society', 'public');
        }

        $this->society->update([
            'name' => $validated['name'],
            'reg_no' => $validated['reg_no'] ?: null,
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'upi_id' => $validated['upi_id'] ?: null,
            'logo_path' => $logoPath,
            'settings' => [
                'currency' => $validated['currency'],
                'financial_year_start' => $validated['financial_year_start'],
                'billing_day' => $validated['billing_day'],
                'grace_days' => $validated['grace_days'],
                'late_fee_amount' => $validated['late_fee_amount'],
            ],
        ]);

        $this->reset('logo');
        session()->flash('status', __('Society profile updated.'));
    }

    public function render()
    {
        return view('livewire.society.profile', [
            'canEdit' => Auth::user()->can('update', $this->society),
        ]);
    }
}
