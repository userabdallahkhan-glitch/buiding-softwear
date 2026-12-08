<?php

namespace App\Livewire;

use App\Models\Flat;
use App\Models\Invoice;
use App\Models\Notice;
use App\Models\WorkRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    public function render()
    {
        $user = Auth::user();
        $term = trim($this->query);
        $results = [];

        if (strlen($term) >= 2 && $user) {
            $like = '%'.$term.'%';

            if ($user->can('flats.view')) {
                foreach (Flat::query()->with('block')->where('flat_no', 'like', $like)->limit(4)->get() as $flat) {
                    $results[] = [
                        'type' => __('Flat'),
                        'label' => "{$flat->flat_no} ({$flat->block->name})",
                        'url' => route('modules.flats.show', $flat),
                    ];
                }
            }

            if ($user->can('billing.view')) {
                foreach (Invoice::query()->where('invoice_no', 'like', $like)->limit(4)->get() as $inv) {
                    $results[] = [
                        'type' => __('Invoice'),
                        'label' => "{$inv->invoice_no} ({$inv->billing_month})",
                        'url' => route('modules.billing'),
                    ];
                }
            }

            if ($user->can('work_requests.view_all')) {
                foreach (WorkRequest::query()->where('request_no', 'like', $like)->orWhere('location', 'like', $like)->limit(4)->get() as $wr) {
                    $results[] = [
                        'type' => __('Work Request'),
                        'label' => "{$wr->request_no} · {$wr->location}",
                        'url' => route('modules.work-requests'),
                    ];
                }
            }

            if ($user->can('notices.view')) {
                foreach (Notice::query()->where('title', 'like', $like)->limit(4)->get() as $notice) {
                    $results[] = [
                        'type' => __('Notice'),
                        'label' => $notice->title,
                        'url' => route('modules.notices'),
                    ];
                }
            }
        }

        return view('livewire.global-search', [
            'results' => $results,
        ]);
    }
}
