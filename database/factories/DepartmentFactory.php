<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$nameAr, $nameEn] = fake()->unique()->randomElement([
            ['تقنية المعلومات', 'Information Technology'],
            ['الموارد البشرية', 'Human Resources'],
            ['المالية', 'Finance'],
            ['المشتريات', 'Procurement'],
            ['الشؤون القانونية', 'Legal Affairs'],
            ['خدمة العملاء', 'Customer Service'],
            ['التسويق', 'Marketing'],
            ['العمليات', 'Operations'],
            ['المبيعات', 'Sales'],
            ['الشؤون الإدارية', 'Administration'],
            ['الهندسة', 'Engineering'],
            ['المرافق', 'Facilities'],
        ]);

        return [
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
        ];
    }
}
