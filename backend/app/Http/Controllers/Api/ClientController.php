<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    // GET /api/admin/clients - clients avec compte, + clients invites (sans compte, via commandes)
    public function index(Request $request)
    {
        $query = User::where('role', 'client')->withCount('orders');

        if ($request->filled('recherche')) {
            $r = $request->recherche;
            $query->where(function ($q) use ($r) {
                $q->where('nom', 'like', "%{$r}%")
                  ->orWhere('prenom', 'like', "%{$r}%")
                  ->orWhere('email', 'like', "%{$r}%");
            });
        }

        $clientsAvecCompte = $query->orderBy('created_at', 'desc')->paginate($request->get('par_page', 15));

        return response()->json($clientsAvecCompte);
    }

    // GET /api/admin/clients/invites - clients ayant commande sans compte (identifies par email)
    public function invites(Request $request)
    {
        $invites = Order::whereNull('user_id')
            ->select('client_nom', 'client_prenom', 'client_email', 'client_telephone', 'client_ville')
            ->selectRaw('COUNT(*) as nombre_commandes, SUM(total) as total_depense, MAX(created_at) as derniere_commande')
            ->groupBy('client_nom', 'client_prenom', 'client_email', 'client_telephone', 'client_ville')
            ->orderByDesc('derniere_commande');

        if ($request->filled('recherche')) {
            $r = $request->recherche;
            $invites->having('client_email', 'like', "%{$r}%")
                ->orHaving('client_nom', 'like', "%{$r}%");
        }

        return response()->json($invites->paginate($request->get('par_page', 15)));
    }

    // GET /api/admin/clients/{user}/historique - historique complet des achats
    public function historique(User $user)
    {
        $orders = Order::with('items')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'client' => $user,
            'commandes' => $orders,
            'total_depense' => $orders->where('statut_paiement', 'paye')->sum('total'),
            'nombre_commandes' => $orders->count(),
        ]);
    }

    // GET /api/admin/clients/historique-invite - historique par email pour client sans compte
    public function historiqueInvite(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $orders = Order::with('items')
            ->whereNull('user_id')
            ->where('client_email', $request->email)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'commandes' => $orders,
            'total_depense' => $orders->where('statut_paiement', 'paye')->sum('total'),
            'nombre_commandes' => $orders->count(),
        ]);
    }

    // PATCH /api/admin/clients/{user}/bloquer
    public function toggleBlock(Request $request, User $user)
    {
        if ($user->role !== 'client') {
            return response()->json(['message' => 'Action reservee aux comptes clients.'], 422);
        }

        $user->update(['is_blocked' => ! $user->is_blocked]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $user->is_blocked ? 'client_bloque' : 'client_debloque',
            'cible_type' => User::class,
            'cible_id' => $user->id,
            'description' => "Client {$user->full_name} " . ($user->is_blocked ? 'bloque' : 'debloque') . '.',
        ]);

        return response()->json(['message' => 'Statut du client mis a jour.', 'user' => $user]);
    }

    // DELETE /api/admin/clients/{user}
    public function destroy(Request $request, User $user)
    {
        if ($user->role !== 'client') {
            return response()->json(['message' => 'Action reservee aux comptes clients.'], 422);
        }

        $nom = $user->full_name;
        $user->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'client_supprime',
            'description' => "Client {$nom} supprime.",
        ]);

        return response()->json(['message' => 'Client supprime avec succes.']);
    }
}
