<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'numero_commande', 'user_id', 'agent_id',
        'client_nom', 'client_prenom', 'client_email', 'client_telephone',
        'client_adresse', 'client_ville', 'client_quartier', 'client_note',
        'moyen_paiement', 'statut_paiement', 'statut',
        'sous_total', 'frais_livraison', 'total',
        'date_confirmation', 'date_livraison',
    ];

    protected function casts(): array
    {
        return [
            'date_confirmation' => 'datetime',
            'date_livraison' => 'datetime',
        ];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public static function genererNumero(): string
    {
        return 'CMD-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
}
