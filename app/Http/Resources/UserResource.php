<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $me = $request->user();

        return [
            'id'          => $this->id,
            'username'    => $this->username,
            'name'        => $this->name,
            'is_admin'    => (bool) $this->is_admin,
            // email показываем только владельцу токена
            'email'       => $this->when($me && $me->id === $this->id, fn () => $this->email),
            'films_count' => $this->whenCounted('films'),
        ];
    }
}
