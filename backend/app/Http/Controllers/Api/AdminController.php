<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    // GET /api/admin/staff - liste des agents + admins
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['agent', 'admin']);

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('recherche')) {
            $r = $request->recherche;
            $query->where(function ($q) use ($r) {
                $q->where('nom', 'like', "%{$r}%")
                  ->orWhere('prenom', 'like', "%{$r}%")
                  ->orWhere('email', 'like', "%{$r}%");
            });
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate($request->get('par_page', 15)));
    }

    // POST /api/admin/staff - creer un agent ou un administrateur
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:100',
            'prenom' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
            'role' => 'required|in:agent,admin',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $data['password'] = Hash::make($data['password']);

        $staff = User::create($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'staff_cree',
            'cible_type' => User::class,
            'cible_id' => $staff->id,
            'description' => ucfirst($staff->role) . " '{$staff->full_name}' cree.",
        ]);

        return response()->json(['message' => ucfirst($data['role']) . ' cree avec succes.', 'user' => $staff], 201);
    }

    // PUT /api/admin/staff/{user}
    public function update(Request $request, User $user)
    {
        if (! in_array($user->role, ['agent', 'admin'])) {
            return response()->json(['message' => 'Utilisateur invalide.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:100',
            'prenom' => 'sometimes|string|max:100',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'telephone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|in:agent,admin',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json(['message' => 'Compte mis a jour.', 'user' => $user]);
    }

    // PATCH /api/admin/staff/{user}/bloquer
    public function toggleBlock(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Vous ne pouvez pas vous bloquer vous-meme.'], 422);
        }

        $user->update(['is_blocked' => ! $user->is_blocked]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $user->is_blocked ? 'staff_bloque' : 'staff_debloque',
            'cible_type' => User::class,
            'cible_id' => $user->id,
            'description' => ucfirst($user->role) . " {$user->full_name} " . ($user->is_blocked ? 'bloque' : 'debloque') . '.',
        ]);

        return response()->json(['message' => 'Statut mis a jour.', 'user' => $user]);
    }

    // DELETE /api/admin/staff/{user}
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
        }

        if (! in_array($user->role, ['agent', 'admin'])) {
            return response()->json(['message' => 'Utilisateur invalide.'], 422);
        }

        $nom = $user->full_name;
        $role = $user->role;
        $user->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'staff_supprime',
            'description' => ucfirst($role) . " {$nom} supprime.",
        ]);

        return response()->json(['message' => 'Compte supprime avec succes.']);
    }

    // GET /api/admin/activity-logs - journal d'activite global (controle total)
    public function activityLogs(Request $request)
    {
        $query = \App\Models\ActivityLog::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        return response()->json($query->paginate($request->get('par_page', 20)));
    }
}
