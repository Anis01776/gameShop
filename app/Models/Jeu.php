<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jeu extends Model
{
    use HasFactory;
    protected $table = 'jeux';

    protected $fillable = ['nomJeu', 'prix', 'description', 'reduction', 'date_limite_reduction', 'categorie', 'image_path', 'published_at'];

    protected function casts(): array
    {
        return [
            'date_limite_reduction' => 'date',
            'published_at' => 'datetime'
        ];
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class, 'jeu_id');
    }

    public function paniers(): HasMany
    {
        return $this->hasMany(Panier::class, 'jeu_id');
    }

    public function boutiques(): HasMany
    {
        return $this->hasMany(Boutique::class, 'jeu_id');
    }

    public function reductionActive(): bool
    {
        return $this->reduction > 0
            && (bool) $this->date_limite_reduction?->endOfDay()->isFuture();
    }

    public function prixFinal(): float
    {
        if (!$this->reductionActive()) {
            return (float) $this->prix;
        }

        return round($this->prix - ($this->prix * $this->reduction / 100), 2);
    }
}
