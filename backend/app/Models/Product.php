<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'nom', 'slug', 'description', 'plateforme', 'editeur',
        'date_sortie', 'prix', 'prix_promo', 'stock', 'image', 'galerie',
        'note_moyenne', 'is_active', 'en_vedette',
    ];

    protected function casts(): array
    {
        return [
            'date_sortie' => 'date',
            'galerie' => 'array',
            'is_active' => 'boolean',
            'en_vedette' => 'boolean',
            'prix' => 'decimal:2',
            'prix_promo' => 'decimal:2',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getPrixFinalAttribute()
    {
        return $this->prix_promo && $this->prix_promo > 0 ? $this->prix_promo : $this->prix;
    }

    public function scopeEnStock($query)
    {
        return $query->where('stock', '>', 0);
    }

    public function scopeActif($query)
    {
        return $query->where('is_active', true);
    }
}
