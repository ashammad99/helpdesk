<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Typical IT support categories. Safe to run repeatedly.
     */
    public function run(): void
    {
        $categories = [
            ['Hardware & Devices', 'الأجهزة والمعدات', TicketPriority::Medium],
            ['Software & Applications', 'البرامج والتطبيقات', TicketPriority::Medium],
            ['Network & Internet', 'الشبكة والإنترنت', TicketPriority::High],
            ['Email & Calendar', 'البريد الإلكتروني والتقويم', TicketPriority::Medium],
            ['Accounts & Access', 'الحسابات والصلاحيات', TicketPriority::High],
            ['Printers & Scanners', 'الطابعات والماسحات الضوئية', TicketPriority::Low],
            ['Phones & VoIP', 'الهواتف والاتصالات', TicketPriority::Low],
            ['Security Incident', 'حادثة أمنية', TicketPriority::Critical],
        ];

        foreach ($categories as [$nameEn, $nameAr, $priority]) {
            Category::updateOrCreate(
                ['name_en' => $nameEn],
                ['name_ar' => $nameAr, 'default_priority' => $priority, 'is_active' => true],
            );
        }
    }
}
