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
                'page_content' => <<<HTML
<p>Last updated: January 2025</p>
<h3>1. Acceptance of Terms</h3>
<p>By accessing or using NumoniX, you agree to be bound by these Terms and Conditions. If you do not agree, please do not use the app.</p>
<h3>2. Membership</h3>
<p>NumoniX offers tiered membership plans that unlock access to lessons, tools, and features. Membership can be cancelled at any time through the NumoniX website.</p>
<h3>3. Use of Content</h3>
<p>All content within NumoniX is the intellectual property of NumoniX and its creators. You may not reproduce, distribute, or create derivative works without explicit written permission.</p>
<h3>4. User Conduct</h3>
<p>You agree to use NumoniX for personal, non-commercial purposes only. Any attempt to reverse-engineer, scrape, or misuse the platform is strictly prohibited.</p>
<h3>5. Account Responsibility</h3>
<p>You are responsible for maintaining the confidentiality of your account credentials. NumoniX is not liable for any loss resulting from unauthorised access to your account.</p>
<h3>6. Termination</h3>
<p>NumoniX reserves the right to suspend or terminate accounts that violate these terms or engage in fraudulent behaviour.</p>
<h3>7. Changes to Terms</h3>
<p>We may update these Terms from time to time. Continued use of NumoniX after changes are posted constitutes acceptance of the revised terms.</p>
<h3>8. Contact</h3>
<p>For questions about these Terms, please contact us through the Help and Support section of the app.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Privacy Policy',
                'page_slug'    => 'privacy-policy',
                'page_content' => <<<HTML
<p>Last updated: January 2025</p>
<h3>1. Information We Collect</h3>
<p>We collect information you provide when creating an account, your usage data within the app, and device information for app functionality.</p>
<h3>2. How We Use Your Information</h3>
<p>Your data is used to provide and improve the NumoniX experience, personalise your learning journey, and send relevant notifications with your consent.</p>
<h3>3. Data Sharing</h3>
<p>We do not sell your personal data. We may share anonymised, aggregated data for analytics. Payment processing is handled securely via the NumoniX website.</p>
<h3>4. Data Retention</h3>
<p>We retain your data for as long as your account is active. You may request deletion at any time through the Manage Account section.</p>
<h3>5. Your Rights</h3>
<p>You have the right to access, correct, or delete your personal data. You may opt out of non-essential communications through Notification settings.</p>
<h3>6. Security</h3>
<p>We implement industry-standard security measures to protect your data. No method of transmission over the internet is completely secure.</p>
<h3>7. Children</h3>
<p>NumoniX is not intended for users under the age of 13. We do not knowingly collect data from children.</p>
<h3>8. Contact</h3>
<p>For privacy-related questions or data requests, please contact us through the Help and Support section.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'User Guide',
                'page_slug'    => 'welcome',
                'page_content' => <<<HTML
<h2>Welcome to NumoniX</h2>
<p>FNH teaches you to see the relationships between sounds -- the gravitational pull of each function within music.</p>
<h3>How to Approach Learning FNH</h3>
<h4>1. Start with the free foundational lessons.</h4>
<p>These will show you the fixed numeric system and the concept of functions: Tonic, Subdominant, and Dominant.</p>
<h4>2. Follow the lessons in order.</h4>
<p>FNH is cumulative -- each lesson builds on the last. Develop understanding progressively.</p>
<h4>3. Listen actively.</h4>
<p>Each example has an audio demonstration. Notice how each function feels: stable, moving, or resolving.</p>
<h4>4. Visualise the flow.</h4>
<p>Pay attention to the Sentence Skeleton diagrams -- they show how functions move across beats.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Tier 2 Composition',
                'page_slug'    => 'tier-2-composition',
                'page_content' => <<<HTML
<h2>Tier 2 Builder</h2>
<p>Use Tier 2 composition to apply FNH directly in creative writing. Start from the functional path, choose the sentence shape, then confirm each movement by ear.</p>
<h3>Suggested workflow</h3>
<p>Choose a tonic centre, map a sentence, add raised functions for lift, and resolve intentionally back to home.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Glossary',
                'page_slug'    => 'glossary',
                'page_content' => <<<HTML
<h3>Fixed Numeric Row</h3>
<p>1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7# -- no enharmonics.</p>
<h3>T (Tonic)</h3>
<p>Core = 3. Foundation chords: 1-3-5, 3-5-7. Resolution and rest.</p>
<h3>S (Subdominant)</h3>
<p>Core = 6. Foundation chords: 4-6-1, 6-1-3. Bridges T and D.</p>
<h3>D (Dominant)</h3>
<p>Core = 2. Foundation chord: 7-2-4 preferred. Drives tension.</p>
<h3>Db (2b)</h3>
<p>Dual identity: home on short hold or tension on long hold. Reversal pivot.</p>
<h3>D# Realm (4#)</h3>
<p>Dominant pivot and temporary home on 1.</p>
<h3>Sentence</h3>
<p>8-beat cycle; strong beats = 1, 3, 5, 7.</p>
<h3>Announcement</h3>
<p>Function declared on a strong beat, held for 1+ beat.</p>
<h3>Noodling</h3>
<p>Decoration on weak beats; does not change function.</p>
<h3>Gravitational Flow</h3>
<p>T -> S -> D -> T basic. Expanded versions include raised functions and reversals.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Complete Glossary',
                'page_slug'    => 'complete-glossary',
                'page_content' => <<<HTML
<h3>I. Fixed Numeric System</h3>
<p>1, 2b, 2, 3, 3#, 4, 4#, 5, 6, 6#, 7, 7# -- The 12-note numeric framework of FNH. Each number represents a fixed chromatic position with no enharmonic equivalence.</p>
<h3>II. Core Functional Families</h3>
<h4>T (Tonic)</h4>
<p>Core: 3. Foundation chords: 1-3-5, 3-5-7. Resolution point or resting centre.</p>
<h4>S (Subdominant)</h4>
<p>Core: 6. Foundation chords: 4-6-1, 6-1-3. Bridges T and D.</p>
<h4>D (Dominant)</h4>
<p>Core: 2. Foundation chords: 2-4-6, 5-7-2, 7-2-4. Drives tension toward T.</p>
<h3>III. Extended Functional Variants</h3>
<p>Raised forms push beyond natural gravitational flow. Temporary expansions or heightened versions of their cores.</p>
<h3>IV. Sentence Architecture</h3>
<p>The full 8-beat harmonic phrase. Strong beats: 1, 3, 5, 7. Beat hierarchy defines rhythmic weight and functional importance.</p>
<h3>V. Gravitational Flow</h3>
<p>The universal FNH path: T -> S -> D -> T. Expanded version includes polarity and reversals.</p>
<h3>VI. Reframing and Relativity</h3>
<p>When a chord or note maintains the same pitch but adopts a new functional identity as time passes.</p>
<h3>VII. Functional Cycles</h3>
<p>A progressive flow through raised functions: T -> t# -> S# -> D -> D# -> T. Used to extend energy and brightness.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Learning FHT',
                'page_slug'    => 'learning-fht',
                'page_content' => <<<HTML
<h2>Learning FNH</h2>
<p>FNH is learned through repeated listening, functional naming, and sentence-level practice. Use each lesson to connect what you hear with where the function wants to move.</p>
<h3>Practice rhythm</h3>
<p>Review the glossary, listen to the lesson examples, complete the quiz, then return to the composition builder to apply the same movement creatively.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'About NumoniX',
                'page_slug'    => 'about-fht',
                'page_content' => <<<HTML
<h2>Welcome to NumoniX</h2>
<h3>Functional Numeric Harmony (FNH)</h3>
<p>Functional Numeric Harmony is a revolutionary approach to understanding music -- one that replaces years of complex traditional study with a clear, intuitive system based on function and flow.</p>
<p>Where traditional theory focuses on memorising scales, chord names, rules and exceptions, FNH teaches you to feel and see harmony as movement -- how each sound functions within a progression.</p>
<p>By focusing on why music moves rather than what the notes are, FNH empowers you to compose and improvise with confidence and clarity, understand harmony visually and intuitively, and analyse songs with smoother transitions.</p>
<h3>The Future of NumoniX</h3>
<p>The Songwriting Lab will apply FNH directly in creative composition. AI Flow Analyser will allow uploaded songs to be visualised through their harmonic flow.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Membership Billing',
                'page_slug'    => 'membership-billing',
                'page_content' => <<<HTML
<h2>Membership and Billing</h2>
<p>Membership unlocks premium lessons, tools, and future composition features. Billing is managed securely through the NumoniX website and can be changed or cancelled there.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'App Usage Learning',
                'page_slug'    => 'app-usage-learning',
                'page_content' => <<<HTML
<h2>App Usage and Learning</h2>
<p>Use the app as a guided learning path. Complete lessons in order, review glossary terms when needed, and keep notification preferences aligned with your learning routine.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'Technical Issues',
                'page_slug'    => 'technical-issues',
                'page_content' => <<<HTML
<h2>Technical Issues</h2>
<p>If you experience login, playback, notification, or account issues, contact support from the Help and Support section. Include your device type, app version, and a short description of the issue.</p>
HTML,
                'status'       => 'Active',
            ],
            [
                'page_title'   => 'App Management',
                'page_slug'    => 'app-management',
                'page_content' => <<<HTML
<h2>App Management</h2>
<p>Manage your account details, password, notification preferences, and account deletion request from the profile area. Essential app settings are stored securely with your account.</p>
HTML,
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
