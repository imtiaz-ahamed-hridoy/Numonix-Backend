<?php

namespace App\Http\Controllers\API\DynamicPage;

use App\Http\Controllers\Controller;
use App\Models\DynamicPage;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DynamicPageController extends Controller
{
    use ApiResponse;

    public function terms()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'terms-of-use')->first();
        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }
        return $this->error("Data not found", 500);
    }

    public function privacy()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'privacy-policy')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    //user guide page

    public function welcome()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'welcome')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    public function tier2Composition()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'tier-2-composition')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    public function glossary()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'glossary')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }
    public function completeGlossary()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'complete-glossary')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    public function learningFHT()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'learning-fht')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    public function aboutFHT()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'about-fht')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }

    public function membershipBilling()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'membership-billing')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }
    public function appUsageLearning()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'app-usage-learning')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }
    public function technicalIssues()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'technical-issues')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }
    public function appManagement()
    {
        $data = DynamicPage::where('status', 'Active')->where('page_slug', 'app-management')->first();

        if ($data) {
            return $this->ok('Data Retrieve Successfully!', $data, 200);
        }

        return $this->error("Data not found", 500);
    }
    

}
