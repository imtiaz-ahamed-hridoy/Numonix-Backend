<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PageResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'subtitle' => $this->subtitle,
            'hero_image' => $this->hero_image ? url($this->hero_image) : null,
            'settings' => $this->settings,
            'sections' => $this->sections->map(function($s){
                return [
                    'id' => $s->id,
                    'type' => $s->type,
                    'order' => $s->order,
                    'content' => $s->content,
                    'settings' => $s->settings,
                ];
            })->values(),
        ];
    }
}
