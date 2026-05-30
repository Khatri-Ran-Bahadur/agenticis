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
            'name' => 'IT',
        ]);

        User::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Ran Bahadur Khatri',
            'email' => 'ranbdrkc201@gmail.com',
            'password' => Hash::make('password'),
        ]);

        // 2. Create Tenant B and its users
        $tenantB = Tenant::create([
            'id' => 'tenant-B',
            'name' => 'Management',
        ]);

        User::create([
            'tenant_id' => $tenantB->id,
            'name' => 'RN Khatri',
            'email' => 'rnkhatri@gmail.com',
            'password' => Hash::make('password'),
        ]);
    }
}
