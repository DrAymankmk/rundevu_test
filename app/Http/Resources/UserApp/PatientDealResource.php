<?php

namespace App\Http\Resources\UserApp;

use Illuminate\Http\Resources\Json\JsonResource;

class PatientDealResource extends JsonResource
{
    public function toArray($request)
    {
        $deal = $this->deal;
        $expired = !$deal || ($deal->expiration_date && $deal->expiration_date->lt(today()));

        return [
            'id' => $this->id,
            'deal_id' => $this->deal_id,
            'generated_code' => $this->generated_code,
            'status' => $this->used ? 'used' : ($expired ? 'expired' : 'active'),
            'used' => $this->used,
            'used_date_time' => $this->used_date_time ? $this->used_date_time->toIso8601String() : null,
            'purchased_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
            'price_after' => $this->price_after,
            'deal' => $deal ? new DealResource($deal) : null,
        ];
    }
}
