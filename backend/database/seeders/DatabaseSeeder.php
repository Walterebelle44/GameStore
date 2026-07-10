<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Comptes de test =====
        User::create([
            'nom' => 'Fongoh',
            'prenom' => 'Admin',
            'email' => 'admin@gamestore.cm',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'telephone' => '+237600000001',
            'ville' => 'Douala',
        ]);

        User::create([
            'nom' => 'Mballa',
            'prenom' => 'Agent',
            'email' => 'agent@gamestore.cm',
            'password' => Hash::make('password'),
            'role' => 'agent',
            'telephone' => '+237600000002',
            'ville' => 'Douala',
        ]);

        User::create([
            'nom' => 'Njoya',
            'prenom' => 'Client',
            'email' => 'client@gamestore.cm',
            'password' => Hash::make('password'),
            'role' => 'client',
            'telephone' => '+237600000003',
            'ville' => 'Douala',
            'adresse' => 'Akwa, Rue de la Joie',
        ]);

        // ===== Categories =====
        $categories = [
            ['nom' => 'Jeux PS5', 'type' => 'jeu'],
            ['nom' => 'Jeux Xbox', 'type' => 'jeu'],
            ['nom' => 'Jeux PC', 'type' => 'jeu'],
            ['nom' => 'Jeux Switch', 'type' => 'jeu'],
            ['nom' => 'Consoles', 'type' => 'console'],
            ['nom' => 'Accessoires', 'type' => 'accessoire'],
        ];

        foreach ($categories as $cat) {
            Category::create([
                'nom' => $cat['nom'],
                'slug' => Str::slug($cat['nom']),
                'type' => $cat['type'],
            ]);
        }

        // ===== Produits demo =====
        $catJeuxPS5 = Category::where('nom', 'Jeux PS5')->first();
        $catConsoles = Category::where('nom', 'Consoles')->first();
        $catAccessoires = Category::where('nom', 'Accessoires')->first();

        $produits = [
            ['nom' => 'EA Sports FC 26', 'category_id' => $catJeuxPS5->id, 'plateforme' => 'PS5', 'editeur' => 'EA Sports', 'prix' => 35000, 'stock' => 25, 'en_vedette' => true],
            ['nom' => "Marvel's Spider-Man 2", 'category_id' => $catJeuxPS5->id, 'plateforme' => 'PS5', 'editeur' => 'Sony', 'prix' => 40000, 'prix_promo' => 32000, 'stock' => 15, 'en_vedette' => true],
            ['nom' => 'God of War Ragnarok', 'category_id' => $catJeuxPS5->id, 'plateforme' => 'PS5', 'editeur' => 'Sony', 'prix' => 38000, 'stock' => 10],
            ['nom' => 'PlayStation 5 Slim', 'category_id' => $catConsoles->id, 'plateforme' => 'PS5', 'editeur' => 'Sony', 'prix' => 380000, 'stock' => 8, 'en_vedette' => true],
            ['nom' => 'Xbox Series X', 'category_id' => $catConsoles->id, 'plateforme' => 'Xbox', 'editeur' => 'Microsoft', 'prix' => 360000, 'stock' => 6],
            ['nom' => 'Nintendo Switch OLED', 'category_id' => $catConsoles->id, 'plateforme' => 'Switch', 'editeur' => 'Nintendo', 'prix' => 250000, 'stock' => 12, 'en_vedette' => true],
            ['nom' => 'Manette DualSense', 'category_id' => $catAccessoires->id, 'plateforme' => 'PS5', 'editeur' => 'Sony', 'prix' => 45000, 'stock' => 30],
            ['nom' => 'Casque Gaming HyperX', 'category_id' => $catAccessoires->id, 'plateforme' => 'Multi', 'editeur' => 'HyperX', 'prix' => 28000, 'stock' => 20],
        ];

        foreach ($produits as $p) {
            Product::create(array_merge($p, [
                'slug' => Str::slug($p['nom']) . '-' . Str::random(6),
                'description' => "Description detaillee pour {$p['nom']}. Produit disponible en stock, livraison rapide a Douala et partout au Cameroun.",
                'date_sortie' => now()->subMonths(rand(1, 24)),
                'note_moyenne' => rand(35, 50) / 10,
            ]));
        }
    }
}
