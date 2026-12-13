<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Safe to run repeatedly.
     */
    public function run(): void
    {
        $departments = [
            ['Information Technology', 'تقنية المعلومات'],
            ['Human Resources', 'الموارد البشرية'],
            ['Finance', 'المالية'],
        ];

        foreach ($departments as [$nameEn, $nameAr]) {
            Department::updateOrCreate(['name_en' => $nameEn], ['name_ar' => $nameAr]);
        }
    }
}
