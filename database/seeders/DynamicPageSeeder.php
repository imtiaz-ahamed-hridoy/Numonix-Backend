<?php

namespace Database\Seeders;

use App\Models\DynamicPage;
use Illuminate\Database\Seeder;

class DynamicPageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'page_title'   => 'Terms of Use',
                'page_slug'    => 'terms-of-use',
                'page_content' => 'Terms of Use',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Privacy Policy',
                'page_slug'    => 'privacy-policy',
                'page_content' => 'Privacy Policy',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Welcome',
                'page_slug'    => 'welcome',
                'page_content' => 'Welcome',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Tier 2 Composition',
                'page_slug'    => 'tier-2-composition',
                'page_content' => 'Tier 2 Composition',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Glossary',
                'page_slug'    => 'glossary',
                'page_content' => 'Glossary',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Complete Glossary',
                'page_slug'    => 'complete-glossary',
                'page_content' => 'Complete Glossary',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Learning FHT',
                'page_slug'    => 'learning-fht',
                'page_content' => 'Learning FHT',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'About FHT',
                'page_slug'    => 'about-fht',
                'page_content' => 'About FHT',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Membership Billing',
                'page_slug'    => 'membership-billing',
                'page_content' => 'Membership Billing',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'App Usage Learning',
                'page_slug'    => 'app-usage-learning',
                'page_content' => 'App Usage Learning',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Technical Issues',
                'page_slug'    => 'technical-issues',
                'page_content' => 'Technical Issues',
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'App Management',
                'page_slug'    => 'app-management',
                'page_content' => 'App Management',
                'status'       => 'Active',
            ],
        ];

        foreach ($pages as $page) {
            DynamicPage::updateOrCreate(
                ['page_slug' => $page['page_slug']],
                $page
            );
        }
    }
}
