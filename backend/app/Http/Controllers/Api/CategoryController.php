<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(['categories' => Category::withCount('products')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => 'required|string|max:100|unique:categories,nom',
            'type' => 'required|in:jeu,console,accessoire',
        ]);

        $data['slug'] = Str::slug($data['nom']);
        $category = Category::create($data);

        return response()->json(['message' => 'Categorie creee.', 'category' => $category], 201);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'nom' => 'sometimes|string|max:100|unique:categories,nom,' . $category->id,
            'type' => 'sometimes|in:jeu,console,accessoire',
        ]);

        if (isset($data['nom'])) {
            $data['slug'] = Str::slug($data['nom']);
        }

        $category->update($data);

        return response()->json(['message' => 'Categorie mise a jour.', 'category' => $category]);
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return response()->json(['message' => 'Impossible de supprimer : des produits utilisent cette categorie.'], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Categorie supprimee.']);
    }
}
