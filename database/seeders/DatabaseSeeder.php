<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data always; demo people and tickets only when DEMO_MODE is on.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            DepartmentSeeder::class,
            CategorySeeder::class,
            SlaPolicySeeder::class,
        ]);

        if (config('app.demo_mode')) {
            $this->call(DemoSeeder::class);
        }
    }
}
