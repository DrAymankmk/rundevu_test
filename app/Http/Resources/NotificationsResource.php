<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class NotificationsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id'            => $this->id,
            'type'          => (int) $this->type,
            'reservation_id' => $this->reservation_id ? (int) $this->reservation_id : null,
            'is_rated'      => $this->is_rated,
            'title'      => $this->title,
            'message'      => $this->message,
            'clinic_id'      => $this->clinic_id,
            'flag'      => (int)$this->flag,
            'url'      => !empty($this->url) ? $this->url : '',
            'coupon_status'      => (int)$this->coupon_status,
            'notification_image'      => $this->image,

        ];
    }
}
