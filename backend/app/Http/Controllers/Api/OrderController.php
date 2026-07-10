<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    // POST /api/orders - creation d'une commande (client connecte ou invite)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'articles' => 'required|array|min:1',
            'articles.*.product_id' => 'required|exists:products,id',
            'articles.*.quantite' => 'required|integer|min:1',

            'client_nom' => 'required|string|max:100',
            'client_prenom' => 'required|string|max:100',
            'client_email' => 'required|email',
            'client_telephone' => 'required|string|max:30',
            'client_adresse' => 'required|string|max:255',
            'client_ville' => 'required|string|max:100',
            'client_quartier' => 'nullable|string|max:100',
            'client_note' => 'nullable|string',
            'moyen_paiement' => 'required|in:orange_money,mtn_momo,especes,carte_bancaire',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $order = DB::transaction(function () use ($request) {
            $sousTotal = 0;
            $itemsData = [];

            foreach ($request->articles as $article) {
                $product = Product::lockForUpdate()->findOrFail($article['product_id']);

                if ($product->stock < $article['quantite']) {
                    abort(422, "Stock insuffisant pour '{$product->nom}'. Stock disponible : {$product->stock}.");
                }

                $prixUnitaire = $product->prix_final;
                $sousTotalArticle = $prixUnitaire * $article['quantite'];
                $sousTotal += $sousTotalArticle;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'nom_produit' => $product->nom,
                    'image_produit' => $product->image,
                    'quantite' => $article['quantite'],
                    'prix_unitaire' => $prixUnitaire,
                    'sous_total' => $sousTotalArticle,
                ];

                $product->decrement('stock', $article['quantite']);
            }

            $fraisLivraison = $sousTotal >= 100000 ? 0 : 2000;

            $order = Order::create([
                'numero_commande' => Order::genererNumero(),
                'user_id' => $request->user()?->id,
                'client_nom' => $request->client_nom,
                'client_prenom' => $request->client_prenom,
                'client_email' => $request->client_email,
                'client_telephone' => $request->client_telephone,
                'client_adresse' => $request->client_adresse,
                'client_ville' => $request->client_ville,
                'client_quartier' => $request->client_quartier,
                'client_note' => $request->client_note,
                'moyen_paiement' => $request->moyen_paiement,
                'statut' => 'en_attente',
                'statut_paiement' => 'en_attente',
                'sous_total' => $sousTotal,
                'frais_livraison' => $fraisLivraison,
                'total' => $sousTotal + $fraisLivraison,
            ]);

            foreach ($itemsData as $item) {
                $order->items()->create($item);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'statut' => 'en_attente',
                'commentaire' => 'Commande creee par le client.',
                'user_id' => $request->user()?->id,
            ]);

            return $order;
        });

        return response()->json([
            'message' => 'Commande enregistree avec succes.',
            'order' => $order->load('items'),
        ], 201);
    }

    // GET /api/orders/mine - historique du client connecte
    public function mine(Request $request)
    {
        $orders = Order::with('items')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($orders);
    }

    // GET /api/orders/track/{numero} - suivi public par numero de commande (+ email pour verif)
    public function track(Request $request, string $numero)
    {
        $order = Order::with(['items', 'statusHistories'])
            ->where('numero_commande', $numero)
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Commande introuvable.'], 404);
        }

        if ($request->filled('email') && strcasecmp($order->client_email, $request->email) !== 0) {
            return response()->json(['message' => 'Email ne correspond pas a cette commande.'], 403);
        }

        return response()->json(['order' => $order]);
    }

    // GET /api/orders/{order}/recu - donnees du bon de commande imprimable
    public function recu(Order $order)
    {
        return response()->json(['order' => $order->load('items')]);
    }

    // ==================== AGENT / ADMIN ====================

    // GET /api/admin/orders - liste complete avec filtres, tri, pagination
    public function adminIndex(Request $request)
    {
        $query = Order::with(['items', 'user', 'agent']);

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('numero_commande', 'like', "%{$recherche}%")
                  ->orWhere('client_nom', 'like', "%{$recherche}%")
                  ->orWhere('client_prenom', 'like', "%{$recherche}%")
                  ->orWhere('client_email', 'like', "%{$recherche}%")
                  ->orWhere('client_telephone', 'like', "%{$recherche}%");
            });
        }

        $query->orderBy($request->get('tri_champ', 'created_at'), $request->get('tri_ordre', 'desc'));

        return response()->json($query->paginate($request->get('par_page', 15)));
    }

    public function adminShow(Order $order)
    {
        return response()->json(['order' => $order->load(['items', 'user', 'agent', 'statusHistories.user'])]);
    }

    // PATCH /api/admin/orders/{order}/statut
    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'statut' => 'required|in:en_attente,confirmee,en_preparation,expediee,livree,annulee',
            'commentaire' => 'nullable|string',
        ]);

        // Restitution du stock si annulation
        if ($data['statut'] === 'annulee' && $order->statut !== 'annulee') {
            foreach ($order->items as $item) {
                if ($item->product) {
                    $item->product->increment('stock', $item->quantite);
                }
            }
        }

        $order->update([
            'statut' => $data['statut'],
            'agent_id' => $order->agent_id ?? $request->user()->id,
            'date_confirmation' => $data['statut'] === 'confirmee' ? now() : $order->date_confirmation,
            'date_livraison' => $data['statut'] === 'livree' ? now() : $order->date_livraison,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'statut' => $data['statut'],
            'commentaire' => $data['commentaire'] ?? null,
            'user_id' => $request->user()->id,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'commande_statut_modifie',
            'cible_type' => Order::class,
            'cible_id' => $order->id,
            'description' => "Commande {$order->numero_commande} passee au statut '{$data['statut']}'.",
        ]);

        return response()->json(['message' => 'Statut de la commande mis a jour.', 'order' => $order]);
    }

    // PATCH /api/admin/orders/{order}/paiement
    public function updatePaymentStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'statut_paiement' => 'required|in:en_attente,paye,echoue,rembourse',
        ]);

        $order->update($data);

        return response()->json(['message' => 'Statut de paiement mis a jour.', 'order' => $order]);
    }

    // GET /api/admin/dashboard/stats
    public function stats(Request $request)
    {
        $stats = [
            'total_commandes' => Order::count(),
            'commandes_en_attente' => Order::where('statut', 'en_attente')->count(),
            'commandes_livrees' => Order::where('statut', 'livree')->count(),
            'chiffre_affaires' => Order::where('statut_paiement', 'paye')->sum('total'),
            'total_produits' => Product::count(),
            'produits_rupture' => Product::where('stock', '<=', 0)->count(),
            'total_clients' => \App\Models\User::where('role', 'client')->count(),
            'commandes_par_statut' => Order::select('statut', DB::raw('count(*) as total'))
                ->groupBy('statut')->pluck('total', 'statut'),
            'ventes_7_derniers_jours' => Order::where('created_at', '>=', now()->subDays(7))
                ->selectRaw('DATE(created_at) as jour, SUM(total) as total')
                ->groupBy('jour')->orderBy('jour')->get(),
            'produits_plus_vendus' => DB::table('order_items')
                ->select('nom_produit', DB::raw('SUM(quantite) as total_vendu'))
                ->groupBy('nom_produit')
                ->orderByDesc('total_vendu')
                ->limit(5)->get(),
        ];

        return response()->json($stats);
    }
}
