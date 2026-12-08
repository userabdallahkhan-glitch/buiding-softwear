<?php

namespace Database\Seeders;

use App\Enums\BillTo;
use App\Enums\ChargeCalcType;
use App\Enums\MeterScope;
use App\Enums\MeterType;
use App\Enums\OccupancyStatus;
use App\Enums\TenantStatus;
use App\Enums\TransactionType;
use App\Enums\WaterSource;
use App\Models\Block;
use App\Models\ChargeType;
use App\Models\EmergencyContact;
use App\Models\Flat;
use App\Models\IncomeExpenseHead;
use App\Models\Meter;
use App\Models\Notice;
use App\Models\Owner;
use App\Models\Society;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WaterSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SocietyDemoSeeder extends Seeder
{
    public function run(): void
    {
        Society::query()->firstOrCreate(
            ['name' => 'Greenwood Heights Apartment Owners Association'],
            [
                'reg_no' => 'KA/BLR/AOA/2024/1082',
                'address' => '42 Outer Ring Road, Bellandur, Bengaluru 560103',
                'phone' => '+91 80 4123 4567',
                'email' => 'office@greenwoodheights.test',
                'upi_id' => 'greenwood@upi',
                'settings' => [
                    'currency' => 'INR',
                    'financial_year_start' => '04-01',
                    'billing_day' => 1,
                    'grace_days' => 10,
                    'late_fee_amount' => 250,
                ],
            ]
        );

        $blocks = [
            Block::query()->firstOrCreate(['name' => 'Block A']),
            Block::query()->firstOrCreate(['name' => 'Block B']),
        ];

        $bhkOptions = [
            ['bhk' => '1BHK', 'area' => 750],
            ['bhk' => '2BHK', 'area' => 1180],
            ['bhk' => '3BHK', 'area' => 1620],
        ];

        $statuses = [
            OccupancyStatus::OwnerOccupied,
            OccupancyStatus::OwnerOccupied,
            OccupancyStatus::TenantOccupied,
            OccupancyStatus::Vacant,
        ];

        foreach ($blocks as $blockIndex => $block) {
            $prefix = $blockIndex === 0 ? 'A' : 'B';

            for ($i = 0; $i < 10; $i++) {
                $floor = intdiv($i, 2) + 1;
                $unit = ($i % 2) + 1;
                $flatNo = sprintf('%s-%d0%d', $prefix, $floor, $unit);
                $spec = $bhkOptions[$i % count($bhkOptions)];
                $status = $statuses[$i % count($statuses)];

                Flat::query()->firstOrCreate(
                    ['block_id' => $block->id, 'flat_no' => $flatNo],
                    [
                        'floor' => $floor,
                        'area_sqft' => $spec['area'],
                        'bhk' => $spec['bhk'],
                        'occupancy_status' => $status,
                        'bill_to' => $status === OccupancyStatus::TenantOccupied && $i % 2 === 0
                            ? BillTo::Tenant
                            : BillTo::Owner,
                    ]
                );
            }
        }

        $users = [
            [
                'name' => 'Rajesh Kumar (Secretary)',
                'email' => 'admin@society.test',
                'phone' => '+91 98450 11111',
                'roles' => ['Society Admin'],
            ],
            [
                'name' => 'Anita Desai (Treasurer)',
                'email' => 'treasurer@society.test',
                'phone' => '+91 98450 22222',
                'roles' => ['Treasurer'],
            ],
            [
                'name' => 'Manjunath S (Supervisor)',
                'email' => 'staff@society.test',
                'phone' => '+91 98450 33333',
                'roles' => ['Maintenance Staff'],
            ],
            [
                'name' => 'Priya Nair (Owner)',
                'email' => 'owner@society.test',
                'phone' => '+91 98450 44444',
                'roles' => ['Owner'],
            ],
            [
                'name' => 'Karthik Rao (Tenant)',
                'email' => 'tenant@society.test',
                'phone' => '+91 98450 55555',
                'roles' => ['Tenant'],
            ],
            [
                'name' => 'Vikram Joshi (Owner & Treasurer)',
                'email' => 'committee@society.test',
                'phone' => '+91 98450 66666',
                'roles' => ['Owner', 'Treasurer'],
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('password'),
                    'locale' => 'en',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles($data['roles']);
        }

        $ownerUser = User::query()->where('email', 'owner@society.test')->first();
        $committeeUser = User::query()->where('email', 'committee@society.test')->first();
        $tenantUser = User::query()->where('email', 'tenant@society.test')->first();

        $flatA101 = Flat::query()->where('flat_no', 'A-101')->first();
        $flatA102 = Flat::query()->where('flat_no', 'A-102')->first();
        $flatA201 = Flat::query()->where('flat_no', 'A-201')->first();

        if ($ownerUser && $flatA101) {
            Owner::query()->firstOrCreate(
                ['user_id' => $ownerUser->id, 'flat_id' => $flatA101->id],
                ['ownership_start' => '2024-01-15', 'is_primary' => true]
            );
        }

        if ($ownerUser && $flatA201) {
            Owner::query()->firstOrCreate(
                ['user_id' => $ownerUser->id, 'flat_id' => $flatA201->id],
                ['ownership_start' => '2024-06-01', 'is_primary' => true]
            );
        }

        if ($committeeUser && $flatA102) {
            Owner::query()->firstOrCreate(
                ['user_id' => $committeeUser->id, 'flat_id' => $flatA102->id],
                ['ownership_start' => '2023-08-10', 'is_primary' => true]
            );
        }

        if ($tenantUser && $flatA201) {
            Tenant::query()->firstOrCreate(
                ['user_id' => $tenantUser->id, 'flat_id' => $flatA201->id, 'status' => TenantStatus::Active],
                [
                    'lease_start' => '2025-02-01',
                    'lease_end' => '2026-01-31',
                    'rent_amount' => 28000,
                    'security_deposit' => 100000,
                    'occupants_count' => 3,
                    'police_verified' => true,
                ]
            );
        }

        ChargeType::query()->firstOrCreate(
            ['name' => 'Monthly Maintenance'],
            [
                'calc_type' => ChargeCalcType::ByBhk,
                'amount' => 0,
                'bhk_rates' => [
                    '1BHK' => 1500,
                    '2BHK' => 2200,
                    '3BHK' => 3000,
                    '4BHK' => 4000,
                ],
                'is_recurring' => true,
                'is_active' => true,
            ]
        );

        ChargeType::query()->firstOrCreate(
            ['name' => 'Sinking Fund'],
            [
                'calc_type' => ChargeCalcType::Fixed,
                'amount' => 300,
                'bhk_rates' => null,
                'is_recurring' => true,
                'is_active' => true,
            ]
        );

        $incomeHeads = [
            ['name' => 'Maintenance Collection', 'is_system' => true],
            ['name' => 'Common Space Rent', 'is_system' => false],
            ['name' => 'Interest', 'is_system' => false],
            ['name' => 'Donations', 'is_system' => false],
            ['name' => 'Penalties', 'is_system' => false],
        ];

        foreach ($incomeHeads as $head) {
            IncomeExpenseHead::query()->firstOrCreate(
                ['type' => TransactionType::Income->value, 'name' => $head['name']],
                ['is_system' => $head['is_system'], 'is_active' => true]
            );
        }

        $expenseHeads = [
            'Security',
            'Housekeeping',
            'Electricity',
            'Water Tanker',
            'Lift AMC',
            'Repairs & Maintenance',
            'Staff Salaries',
            'Garden',
            'Legal & Audit',
        ];

        foreach ($expenseHeads as $name) {
            IncomeExpenseHead::query()->firstOrCreate(
                ['type' => TransactionType::Expense->value, 'name' => $name],
                ['is_system' => false, 'is_active' => true]
            );
        }

        $vendors = [
            ['name' => 'ShieldGuard Security Services', 'service' => 'Security', 'phone' => '+91 98451 10001'],
            ['name' => 'Kaveri Water Tankers', 'service' => 'Water Tanker', 'phone' => '+91 98451 10002'],
            ['name' => 'Apex Lift & Elevators', 'service' => 'Lift AMC', 'phone' => '+91 98451 10003'],
        ];

        foreach ($vendors as $vendor) {
            Vendor::query()->firstOrCreate(
                ['name' => $vendor['name']],
                ['service' => $vendor['service'], 'phone' => $vendor['phone'], 'is_active' => true]
            );
        }

        $contacts = [
            ['name' => 'Fire Brigade', 'type' => 'fire', 'phone' => '101', 'notes' => 'National Emergency'],
            ['name' => 'Police Control Room', 'type' => 'police', 'phone' => '100', 'notes' => '24x7 Emergency'],
            ['name' => 'Ambulance Service', 'type' => 'ambulance', 'phone' => '108', 'notes' => 'Medical Emergency'],
            ['name' => 'Ramesh Electricals', 'type' => 'electrician', 'phone' => '+91 98452 20001', 'notes' => 'On-call Electrician'],
            ['name' => 'Ganesh Plumbing', 'type' => 'plumber', 'phone' => '+91 98452 20002', 'notes' => 'On-call Plumber'],
            ['name' => 'Apex Lift Helpline', 'type' => 'lift_vendor', 'phone' => '+91 98452 20003', 'notes' => '24x7 Lift Rescue'],
        ];

        foreach ($contacts as $contact) {
            EmergencyContact::query()->firstOrCreate(
                ['name' => $contact['name'], 'type' => $contact['type']],
                ['phone' => $contact['phone'], 'notes' => $contact['notes'], 'is_active' => true]
            );
        }

        $schedules = [
            ['source' => WaterSource::Municipal, 'slot_name' => 'Morning Municipal Supply', 'start_time' => '06:30', 'end_time' => '08:30', 'notes' => 'Block A & B'],
            ['source' => WaterSource::Borewell, 'slot_name' => 'Evening Borewell Supply', 'start_time' => '18:00', 'end_time' => '20:00', 'notes' => 'Overhead Tanks'],
        ];

        foreach ($schedules as $schedule) {
            WaterSchedule::query()->firstOrCreate(
                ['slot_name' => $schedule['slot_name']],
                [
                    'source' => $schedule['source'],
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                    'notes' => $schedule['notes'],
                    'is_active' => true,
                ]
            );
        }

        Meter::query()->firstOrCreate(
            ['meter_no' => 'BESCOM-COM-01'],
            [
                'type' => MeterType::Electricity,
                'scope' => MeterScope::Common,
                'location' => 'Main Panel, Lift & Common Lights',
                'is_active' => true,
            ]
        );

        $adminUser = User::query()->where('email', 'admin@society.test')->first();
        if ($adminUser) {
            Notice::query()->firstOrCreate(
                ['title' => 'Welcome to Greenwood Heights Society Portal'],
                [
                    'body' => 'Use this portal to view monthly maintenance dues, pay via UPI QR, raise common-area work requests, and check daily water supply timings.',
                    'is_pinned' => true,
                    'posted_by' => $adminUser->id,
                    'published_at' => now(),
                ]
            );
        }
    }
}
