<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    // GET /api/products - Catalogue public avec tri, filtre, pagination
    public function index(Request $request)
    {
        $query = Product::with('category')->actif();

        if ($request->filled('recherche')) {
            $recherche = $request->recherche;
            $query->where(function ($q) use ($recherche) {
                $q->where('nom', 'like', "%{$recherche}%")
                  ->orWhere('editeur', 'like', "%{$recherche}%")
                  ->orWhere('plateforme', 'like', "%{$recherche}%");
            });
        }

        if ($request->filled('categorie_id')) {
            $query->where('category_id', $request->categorie_id);
        }

        if ($request->filled('plateforme')) {
            $query->where('plateforme', $request->plateforme);
        }

        if ($request->filled('prix_min')) {
            $query->where('prix', '>=', $request->prix_min);
        }

        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }

        if ($request->boolean('en_stock')) {
            $query->enStock();
        }

        if ($request->boolean('en_vedette')) {
            $query->where('en_vedette', true);
        }

        // Tri
        $tri = $request->get('tri', 'recent');
        match ($tri) {
            'prix_asc' => $query->orderBy('prix', 'asc'),
            'prix_desc' => $query->orderBy('prix', 'desc'),
            'nom_asc' => $query->orderBy('nom', 'asc'),
            'nom_desc' => $query->orderBy('nom', 'desc'),
            'populaire' => $query->orderBy('note_moyenne', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        $perPage = $request->get('par_page', 12);
        $products = $query->paginate($perPage);

        return response()->json($products);
    }

    // GET /api/products/{slug}
    public function show(string $slug)
    {
        $product = Product::with('category')->where('slug', $slug)->firstOrFail();
        return response()->json(['product' => $product]);
    }

    // GET /api/admin/products - liste complete (agents/admin), inclut inactifs
    public function adminIndex(Request $request)
    {
        $query = Product::with('category');

        if ($request->filled('recherche')) {
            $query->where('nom', 'like', "%{$request->recherche}%");
        }

        if ($request->filled('categorie_id')) {
            $query->where('category_id', $request->categorie_id);
        }

        $query->orderBy($request->get('tri_champ', 'created_at'), $request->get('tri_ordre', 'desc'));

        return response()->json($query->paginate($request->get('par_page', 15)));
    }

    // POST /api/admin/products
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'plateforme' => 'nullable|string|max:100',
            'editeur' => 'nullable|string|max:100',
            'date_sortie' => 'nullable|date',
            'prix' => 'required|numeric|min:0',
            'prix_promo' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|max:4096',
            'en_vedette' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $data['slug'] = Str::slug($data['nom']) . '-' . Str::random(6);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'produit_ajoute',
            'cible_type' => Product::class,
            'cible_id' => $product->id,
            'description' => "Produit '{$product->nom}' ajoute au catalogue.",
        ]);

        return response()->json(['message' => 'Produit ajoute avec succes.', 'product' => $product], 201);
    }

    // PUT/POST /api/admin/products/{product}
    public function update(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'sometimes|exists:categories,id',
            'nom' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'plateforme' => 'nullable|string|max:100',
            'editeur' => 'nullable|string|max:100',
            'date_sortie' => 'nullable|date',
            'prix' => 'sometimes|numeric|min:0',
            'prix_promo' => 'nullable|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'image' => 'nullable|image|max:4096',
            'is_active' => 'nullable|boolean',
            'en_vedette' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'produit_modifie',
            'cible_type' => Product::class,
            'cible_id' => $product->id,
            'description' => "Produit '{$product->nom}' modifie.",
        ]);

        return response()->json(['message' => 'Produit mis a jour.', 'product' => $product]);
    }

    // DELETE /api/admin/products/{product}
    public function destroy(Request $request, Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $nom = $product->nom;
        $product->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'produit_supprime',
            'description' => "Produit '{$nom}' supprime du catalogue.",
        ]);

        return response()->json(['message' => 'Produit supprime avec succes.']);
    }

    // PATCH /api/admin/products/{product}/toggle-active
    public function toggleActive(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);
        return response()->json(['message' => 'Statut du produit modifie.', 'product' => $product]);
    }

    // GET /api/products/plateformes - liste des plateformes distinctes pour filtres
    public function plateformes()
    {
        $plateformes = Product::whereNotNull('plateforme')->distinct()->pluck('plateforme');
        return response()->json(['plateformes' => $plateformes]);
    }
}
