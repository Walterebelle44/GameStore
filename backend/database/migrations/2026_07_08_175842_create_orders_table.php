<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('numero_commande')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();

            // Infos client (formulaire, meme sans compte)
            $table->string('client_nom');
            $table->string('client_prenom');
            $table->string('client_email');
            $table->string('client_telephone');
            $table->string('client_adresse');
            $table->string('client_ville');
            $table->string('client_quartier')->nullable();
            $table->text('client_note')->nullable();

            $table->enum('moyen_paiement', ['orange_money', 'mtn_momo', 'especes', 'carte_bancaire'])->default('especes');
            $table->enum('statut_paiement', ['en_attente', 'paye', 'echoue', 'rembourse'])->default('en_attente');
            $table->enum('statut', ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree', 'annulee'])->default('en_attente');

            $table->decimal('sous_total', 12, 2);
            $table->decimal('frais_livraison', 10, 2)->default(0);
            $table->decimal('total', 12, 2);

            $table->timestamp('date_confirmation')->nullable();
            $table->timestamp('date_livraison')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
