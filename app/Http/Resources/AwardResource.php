<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AwardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'year'      => $this->award_year,
            'award'     => $this->award_name,
            'category'  => $this->category,
            'is_winner' => (bool) $this->is_winner,
            'status'    => $this->is_winner ? 'Победа' : 'Номинация',
        ];
    }
}
