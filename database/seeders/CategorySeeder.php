<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * PRD §9.1: the five seeded ticket and KB categories.
     */
    public const CATEGORIES = [
        'billing' => ['Billing', 'Invoices, payments, refunds and plan changes.'],
        'technical' => ['Technical', 'Errors, bugs and anything not working as expected.'],
        'account' => ['Account', 'Sign-in, profile, access and security questions.'],
        'feature-request' => ['Feature request', 'Ideas and requests for new functionality.'],
        'other' => ['Other', 'Anything that does not fit another category.'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $slug => [$name, $description]) {
            Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description]);
        }
    }
}
