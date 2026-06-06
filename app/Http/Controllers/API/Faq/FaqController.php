<?php

namespace App\Http\Controllers\API\Faq;

use App\Models\Faq;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;

class FaqController extends Controller
{
    use ApiResponse;

    /**
     * Get all active FAQs grouped by section.
     * Response format: [{ section: "...", items: [{ id, question, answer }, ...] }, ...]
     */
    public function index(){
        $faqs = Faq::where('status', 'Active')
            ->orderBy('section')
            ->orderBy('id')
            ->get();

        if($faqs->count() > 0){
            $grouped = $faqs->groupBy(function($item) {
                return $item->section ?: 'General';
            })->map(function($items, $section) {
                return [
                    'section' => $section,
                    'items' => $items->map(function($item) {
                        return [
                            'id' => $item->id,
                            'question' => $item->question,
                            'answer' => $item->answer,
                        ];
                    })->values(),
                ];
            })->values();

            return $this->ok("Data found", $grouped, 200);
        }else{
           return $this->success('No Data found', [], 200);
        }
    }
}
