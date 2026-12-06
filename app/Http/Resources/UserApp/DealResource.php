<?php

namespace App\Http\Resources\UserApp;

use Illuminate\Http\Resources\Json\JsonResource;

class DealResource extends JsonResource
{
    public function toArray($request)
    {
        $lang = $request->header('lang') === 'en' ? 'en' : 'ar';

        return [
            'id' => $this->id,
            'title' => $this->localizedTitle($lang),
            'description' => $this->localizedDescription($lang),
            'conditions' => $this->localizedConditions($lang),
            'image' => $this->image ?: optional($this->clinic)->image,
            'clinic_id' => $this->clinic_id,
            'clinic_name' => $lang === 'en'
                ? (optional($this->clinic)->name_en ?: optional($this->clinic)->name)
                : (optional($this->clinic)->name ?: optional($this->clinic)->name_en),
            'specialty_id' => $this->specialty_id,
            'specialty' => $this->specialty ? $this->specialty->localizedName($lang) : null,
            'price_before' => $this->price_before,
            'price_after' => $this->price_after,
            'saving_amount' => number_format(max(0, (float) $this->price_before - (float) $this->price_after), 2, '.', ''),
            'currency' => 'SAR',
            'expiration_date' => $this->expiration_date ? $this->expiration_date->toDateString() : null,
            'is_available' => $this->isAvailable(),
        ];
    }
}
