<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            RoleSeeder::class,
            PaymentGatewaySettingSeeder::class,
            PlatformSettingSeeder::class,
            CourseCategorySeeder::class,
            CourseLanguageSeeder::class,
            BlogCategorySeeder::class,
            BlogPostSeeder::class,
            MenuSeeder::class,
            FrontendSettingSeeder::class,
            CustomPageSeeder::class,
        ];

        if (app()->environment(['local', 'testing'])) {
            array_splice($seeders, 1, 0, [AdminSeeder::class]);
        }

        $this->call($seeders);
    }
}
