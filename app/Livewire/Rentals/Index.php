<?php

namespace App\Livewire\Rentals;

use App\Enums\RentalListingStatus;
use App\Models\Flat;
use App\Models\RentalEnquiry;
use App\Models\RentalListing;
use App\Services\Rentals\RentalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    // Create listing
    public bool $showCreateForm = false;

    public ?int $flatId = null;

    public float $rentAmount = 25000;

    public float $securityDeposit = 100000;

    public string $availableFrom = '';

    public string $description = '';

    public array $photos = [];

    // Enquiry form
    public ?int $enquiringListingId = null;

    public string $enquiryName = '';

    public string $enquiryEmail = '';

    public string $enquiryPhone = '';

    public string $enquiryMessage = '';

    public function mount(): void
    {
        $this->availableFrom = now()->toDateString();
        $user = Auth::user();
        $this->enquiryName = $user->name;
        $this->enquiryEmail = $user->email;
        $this->enquiryPhone = (string) ($user->phone ?? '');
    }

    public function createListing(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'flatId' => ['required', 'exists:flats,id'],
            'rentAmount' => ['required', 'numeric', 'min:1'],
            'securityDeposit' => ['required', 'numeric', 'min:0'],
            'availableFrom' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
            'photos.*' => ['nullable', 'image', 'max:4096'],
        ]);

        if (! $user->can('rentals.manage')) {
            $ownsFlat = Flat::query()
                ->where('id', $validated['flatId'])
                ->whereHas('owners', fn ($q) => $q->where('user_id', $user->id)->whereNull('ownership_end'))
                ->exists();
            abort_unless($ownsFlat, 403);
        }

        $photoPaths = [];
        foreach ($this->photos as $photo) {
            $photoPaths[] = $photo->store('rentals', 'public');
        }

        RentalListing::query()->create([
            'flat_id' => $validated['flatId'],
            'listed_by' => $user->id,
            'rent_amount' => number_format((float) $validated['rentAmount'], 2, '.', ''),
            'security_deposit' => number_format((float) $validated['securityDeposit'], 2, '.', ''),
            'available_from' => $validated['availableFrom'],
            'description' => $validated['description'],
            'photos' => $photoPaths ?: null,
            'status' => RentalListingStatus::Available,
            'is_approved' => $user->can('rentals.manage'),
            'approved_by' => $user->can('rentals.manage') ? $user->id : null,
            'approved_at' => $user->can('rentals.manage') ? now() : null,
        ]);

        $this->reset(['description', 'photos', 'showCreateForm']);
        session()->flash('status', $user->can('rentals.manage')
            ? __('Rental listing published.')
            : __('Rental listing submitted for Admin approval.'));
    }

    public function approveListing(int $listingId): void
    {
        abort_unless(Auth::user()->can('rentals.manage'), 403);

        $listing = RentalListing::query()->findOrFail($listingId);
        $listing->update([
            'is_approved' => true,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        session()->flash('status', __('Rental listing approved and live.'));
    }

    public function updateListingStatus(int $listingId, string $status): void
    {
        $listing = RentalListing::query()->findOrFail($listingId);
        abort_unless(Auth::user()->can('rentals.manage') || $listing->listed_by === Auth::id(), 403);

        $validatedStatus = RentalListingStatus::from($status);
        $listing->update(['status' => $validatedStatus]);

        session()->flash('status', __('Listing status updated.'));
    }

    public function openEnquiry(int $listingId): void
    {
        $this->enquiringListingId = $listingId;
        $this->enquiryMessage = '';
    }

    public function submitEnquiry(): void
    {
        $validated = $this->validate([
            'enquiringListingId' => ['required', 'exists:rental_listings,id'],
            'enquiryName' => ['required', 'string', 'max:255'],
            'enquiryEmail' => ['required', 'email', 'max:255'],
            'enquiryPhone' => ['required', 'string', 'max:20'],
            'enquiryMessage' => ['nullable', 'string', 'max:1000'],
        ]);

        RentalEnquiry::query()->create([
            'listing_id' => $validated['enquiringListingId'],
            'submitted_by' => Auth::id(),
            'name' => $validated['enquiryName'],
            'email' => $validated['enquiryEmail'],
            'phone' => $validated['enquiryPhone'],
            'message' => $validated['enquiryMessage'] ?: null,
            'status' => 'new',
        ]);

        $this->reset(['enquiringListingId', 'enquiryMessage']);
        session()->flash('status', __('Enquiry submitted.'));
    }

    public function convertToTenant(int $enquiryId, RentalService $service): void
    {
        $enquiry = RentalEnquiry::query()->with('listing')->findOrFail($enquiryId);
        abort_unless(
            Auth::user()->can('rentals.manage') || $enquiry->listing->listed_by === Auth::id(),
            403
        );

        $service->convertEnquiryToTenant($enquiry);
        session()->flash('status', __('Enquiry converted into active Tenant record!'));
    }

    public function render()
    {
        $user = Auth::user();
        $canManage = $user->can('rentals.manage');

        $listings = RentalListing::query()
            ->with(['flat.block', 'lister', 'enquiries'])
            ->when(! $canManage, function ($query) use ($user) {
                $query->where('is_approved', true)
                    ->orWhere('listed_by', $user->id);
            })
            ->orderBy('is_approved')
            ->orderByDesc('created_at')
            ->get();

        $myFlats = $canManage
            ? Flat::query()->with('block')->orderBy('flat_no')->get()
            : Flat::query()->with('block')
                ->whereHas('owners', fn ($q) => $q->where('user_id', $user->id)->whereNull('ownership_end'))
                ->orderBy('flat_no')
                ->get();

        return view('livewire.rentals.index', [
            'listings' => $listings,
            'myFlats' => $myFlats,
            'canManage' => $canManage,
            'statuses' => RentalListingStatus::cases(),
        ]);
    }
}
