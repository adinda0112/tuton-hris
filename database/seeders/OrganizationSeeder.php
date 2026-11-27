<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $organization = [
            'Manajemen' => ['Direktur'],
            'Sales' => ['Supervisor', 'Sales'],
            'Administrasi' => ['Koor. Admin', 'Admin'],
            'Perpajakan' => ['Pajak'],
            'Gudang' => ['Koor. Gudang', 'Gudang'],
            'Dropping' => ['Koor. Dropping', 'Dropping'],
        ];

        DB::transaction(function () use ($organization) {
            foreach ($organization as $name => $positions) {
                $department = Department::firstOrCreate(['name' => $name]);

                foreach ($positions as $position) {
                    Position::firstOrCreate(['name' => $position], ['department_id' => $department->id]);
                }
            }
        });
    }
}
