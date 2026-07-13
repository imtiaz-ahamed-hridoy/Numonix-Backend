<?php

namespace App\Http\Resources\Learning;

use App\Services\LearningElementFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LearningElementResource extends JsonResource
{
    private $checklistProgressMap;

    public function __construct($resource, $checklistProgressMap = [])
    {
        parent::__construct($resource);
        $this->checklistProgressMap = $checklistProgressMap;
    }

    public function toArray(Request $request): array
    {
        $element = $this->resource;

        $formattedData = LearningElementFormatter::format(
            $element->type,
            $element->data ?? new \stdClass(),
            $this->checklistProgressMap,
            $element->id
        );

        $payload = [
            'id'   => $element->id,
            'type' => $element->type,
        ];

        // sentence_visual: promote mode/title/description to top level
        if ($element->type === 'sentence_visual') {
            if (array_key_exists('mode', $formattedData)) {
                $payload['mode'] = $formattedData['mode'];
                unset($formattedData['mode']);
            }
            if (array_key_exists('title', $formattedData)) {
                $payload['title'] = $formattedData['title'];
                unset($formattedData['title']);
            }
            if (array_key_exists('description', $formattedData)) {
                $payload['description'] = $formattedData['description'];
                unset($formattedData['description']);
            }
        }

        $payload['data']     = $formattedData;
        $payload['file_url'] = $element->file_url;

        return $payload;
    }
}
