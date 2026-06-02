<?php

namespace App\Http\Controllers\API\DynamicPage;

use App\Http\Controllers\Controller;
use App\Models\DynamicPage;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DynamicPageController extends Controller
{
    use ApiResponse;

    private function page(string $slug)
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', $slug)->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data);
        }

        return $this->error('Data not found.', 404);
    }

    public function terms()
    {
        return $this->page('terms-of-use');
    }

    public function privacy()
    {
        return $this->page('privacy-policy');
    }

    //user guide page

    public function welcome()
    {
        return $this->page('welcome');
    }

    public function tier2Composition()
    {
        return $this->page('tier-2-composition');
    }

    public function glossary()
    {
        return $this->page('glossary');
    }
    public function completeGlossary()
    {
        return $this->page('complete-glossary');
    }

    public function learningFHT()
    {
        return $this->page('learning-fht');
    }

    public function aboutFHT()
    {
        return $this->page('about-fht');
    }

    public function membershipBilling()
    {
        return $this->page('membership-billing');
    }
    public function appUsageLearning()
    {
        return $this->page('app-usage-learning');
    }
    public function technicalIssues()
    {
        return $this->page('technical-issues');
    }
    public function appManagement()
    {
        return $this->page('app-management');
    }
}
