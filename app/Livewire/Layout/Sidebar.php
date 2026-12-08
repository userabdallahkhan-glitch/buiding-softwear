<?php

namespace App\Livewire\Layout;

use App\Models\Society;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Sidebar extends Component
{
    /**
     * Build the role- and permission-gated sidebar menu for the current user.
     *
     * @return array<int, array{label: string, route: string, active: string, badge: ?string}>
     */
    public function getMenuItemsProperty(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        $items = [
            [
                'label' => __('Dashboard'),
                'route' => 'dashboard',
                'active' => 'dashboard',
                'badge' => null,
            ],
        ];

        $isAdmin = $user->hasRole('Society Admin');
        $isTreasurer = $user->hasRole('Treasurer');
        $isStaff = $user->hasRole('Maintenance Staff');
        $isOwner = $user->hasRole('Owner');
        $isTenant = $user->hasRole('Tenant');

        if ($user->can('society.view')) {
            $items[] = [
                'label' => __('Society Profile'),
                'route' => 'modules.society',
                'active' => 'modules.society',
                'badge' => null,
            ];
        }

        if ($user->can('flats.view')) {
            $items[] = [
                'label' => __('Blocks & Flats'),
                'route' => 'modules.flats',
                'active' => 'modules.flats*',
                'badge' => null,
            ];
        }

        if ($user->can('residents.manage')) {
            $items[] = [
                'label' => __('Residents & Tenants'),
                'route' => 'modules.residents',
                'active' => 'modules.residents',
                'badge' => null,
            ];
        }

        if ($user->can('billing.view')) {
            $items[] = [
                'label' => __('Billing & Dues'),
                'route' => 'modules.billing',
                'active' => 'modules.billing',
                'badge' => null,
            ];
        }

        if ($user->can('payments.verify')) {
            $items[] = [
                'label' => __('Payment Verification'),
                'route' => 'modules.payments.verify',
                'active' => 'modules.payments.verify',
                'badge' => null,
            ];
        }

        if ($user->can('finance.view')) {
            $items[] = [
                'label' => __('Income & Expense'),
                'route' => 'modules.finance',
                'active' => 'modules.finance*',
                'badge' => null,
            ];
        }

        if ($user->can('work_requests.view_all')) {
            $items[] = [
                'label' => __('Work Requests'),
                'route' => 'modules.work-requests',
                'active' => 'modules.work-requests',
                'badge' => null,
            ];
        }

        if ($user->can('emergencies.trigger')) {
            $items[] = [
                'label' => __('Emergencies'),
                'route' => 'modules.emergencies',
                'active' => 'modules.emergencies',
                'badge' => null,
            ];
        }

        if ($user->can('water.view')) {
            $items[] = [
                'label' => __('Water Supply'),
                'route' => 'modules.water',
                'active' => 'modules.water',
                'badge' => null,
            ];
        }

        if ($user->can('meters.view')) {
            $items[] = [
                'label' => __('Meters & Bills'),
                'route' => 'modules.meters',
                'active' => 'modules.meters',
                'badge' => null,
            ];
        }

        if ($user->can('rentals.view')) {
            $items[] = [
                'label' => __('Rentals'),
                'route' => 'modules.rentals',
                'active' => 'modules.rentals',
                'badge' => null,
            ];
        }

        if ($isOwner || $isTenant) {
            if ($isOwner) {
                $items[] = [
                    'label' => __('My Flats'),
                    'route' => 'modules.my-flats',
                    'active' => 'modules.my-flats',
                    'badge' => null,
                ];
            }

            $items[] = [
                'label' => __('My Dues'),
                'route' => 'modules.my-dues',
                'active' => 'modules.my-dues',
                'badge' => null,
            ];

            $items[] = [
                'label' => __('My Requests'),
                'route' => 'modules.my-requests',
                'active' => 'modules.my-requests',
                'badge' => null,
            ];
        }

        if ($user->can('notices.view')) {
            $items[] = [
                'label' => __('Notices'),
                'route' => 'modules.notices',
                'active' => 'modules.notices',
                'badge' => null,
            ];
        }

        if ($user->can('audit.view')) {
            $items[] = [
                'label' => __('Audit Logs'),
                'route' => 'modules.audit-logs',
                'active' => 'modules.audit-logs',
                'badge' => null,
            ];
        }

        unset($isAdmin, $isTreasurer, $isStaff);

        return $items;
    }

    public function render()
    {
        return view('livewire.layout.sidebar', [
            'society' => Society::current(),
            'menuItems' => $this->menuItems,
        ]);
    }
}
