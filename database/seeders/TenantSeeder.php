<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Tenant A and its users
        $tenantA = Tenant::create([
            'id' => 'tenant-A',
            'name' => 'IT Cor',
        ]);

        User::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Randai IT Cor',
            'email' => 'randai@itcor.com',
            'password' => Hash::make('password'),
        ]);

        // 2. Create Tenant B and its users
        $tenantB = Tenant::create([
            'id' => 'tenant-B',
            'name' => 'Hardware',
        ]);

        User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Ran Hardware',
            'email' => 'rankc@hardware.com',
            'password' => Hash::make('password'),
        ]);
    }
}
