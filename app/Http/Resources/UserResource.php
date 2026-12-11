<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'avatar' => $this->avatar,
            'phone' => $this->phone,
            'address' => $this->address,
            'is_admin' => $this->is_admin,
            'is_department_official' => $this->is_department_official,
            'email_verified_at' => $this->email_verified_at?->toDateTimeString(),
            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
            
            // Stats (if loaded)
            'issues_count' => $this->when(isset($this->issues_count), $this->issues_count),
            'comments_count' => $this->when(isset($this->comments_count), $this->comments_count),
            'votes_count' => $this->when(isset($this->votes_count), $this->votes_count),
        ];
    }
}
