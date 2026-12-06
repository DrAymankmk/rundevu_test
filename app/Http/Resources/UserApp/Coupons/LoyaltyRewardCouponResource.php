<?php

namespace App\Http\Resources\UserApp\Coupons;

use Illuminate\Http\Resources\Json\JsonResource;

class LoyaltyRewardCouponResource extends JsonResource
{
    public function toArray($request)
    {
        $clinic = $this->clinic;

        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'service_name_ar' => $this->service_name_ar,
            'service_name_en' => $this->service_name_en,
            'details_ar' => $this->details_ar,
            'details_en' => $this->details_en,
            'price_before_discount' => $this->price_before_discount,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'price_after_discount' => $this->price_after_discount,
            'discount_amount' => $this->discountCost(),
            'points_cost' => (int) $this->points_required,
            'points_required' => (int) $this->points_required,
            'usage_limit' => (int) $this->usage_limit,
            'usage_count' => (int) $this->usage_count,
            'remaining_usage' => $this->usage_limit > 0
                ? max(0, (int) $this->usage_limit - (int) $this->usage_count)
                : null,
            'expires_at' => $this->expires_at ? $this->expires_at->toDateString() : null,
            'branch_ids' => $this->branch_ids ?? [],
            'show_on_mobile_home' => (bool) $this->show_on_mobile_home,
            'status' => (int) $this->status,
            'clinic' => $clinic ? [
                'id' => $clinic->id,
                'name' => $clinic->name,
                'name_en' => $clinic->name_en,
                'image' => $clinic->image,
                'app_type' => (int) $clinic->app_type,
                'phone' => (string) ($clinic->phone ?? ''),
                'lat' => (string) ($clinic->lat ?? ''),
                'lng' => (string) ($clinic->lng ?? ''),
                'address' => (string) ($clinic->address ?? ''),
                'address_en' => (string) ($clinic->address_en ?? ''),
            ] : null,
        ];
    }
}
