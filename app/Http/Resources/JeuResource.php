<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class JeuResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return  [
            'id' => $this->id,
            'game_name' => $this->nomJeu,
            'description' => $this->description,
            'price' => $this->prix,
            'discount' => $this->reduction,
            'discount_end_date' => $this->date_limite_reduction?->format('Y-m-d'),
            'final_price' => $this->prixFinal(),
            'published_at' => $this->published_at?->toISOString(),
            'image_url' => $this->image_path
                ? Storage::disk(config('filesystems.uploads'))->url($this->image_path)
                : null,
        ];
    }
}
