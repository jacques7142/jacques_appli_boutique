<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Afficher tous les utilisateurs (Propriétaire & Admin uniquement)
     * → Cahier des charges page 2 : "Tableau de bord pour gérer les utilisateurs"
     */
    public function index()
    {
        $users = User::select('id', 'name', 'email', 'role', 'created_at')
                     ->orderBy('role')
                     ->orderBy('name')
                     ->get();

        return response()->json([
            'message' => 'Liste des utilisateurs',
            'data' => $users
        ]);
    }

    /**
     * Créer un nouvel utilisateur (Propriétaire & Admin uniquement)
     * → Page 2 : "Création/suppression des comptes par le gérant"
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:administrateur,vendeur', // Propriétaire ne peut pas être créé ici
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return response()->json([
            'message' => 'Utilisateur créé avec succès',
            'user' => $user
        ], 201);
    }

    /**
     * Afficher un utilisateur
     */
    public function show(User $user)
    {
        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role', 'created_at'])
        ]);
    }

    /**
     * Mettre à jour un utilisateur (Propriétaire & Admin uniquement)
     */
    public function update(Request $request, User $user)
    {
        // Empêche la modification du propriétaire
        if ($user->role === 'proprietaire') {
            return response()->json(['error' => 'Impossible de modifier le propriétaire'], 403);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes', 'required', 'email',
                Rule::unique('users', 'email')->ignore($user->id)
            ],
            'password' => 'sometimes|nullable|string|min:6|confirmed',
            'role' => 'sometimes|required|in:administrateur,vendeur'
        ]);

        $user->update([
            'name' => $request->name ?? $user->name,
            'email' => $request->email ?? $user->email,
            'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
            'role' => $request->role ?? $user->role,
        ]);

        return response()->json([
            'message' => 'Utilisateur mis à jour',
            'user' => $user->only(['id', 'name', 'email', 'role'])
        ]);
    }

    /**
     * Supprimer un utilisateur (Propriétaire uniquement)
     * → Page 2 : "Suppression des comptes par le gérant"
     */
    public function destroy(User $user)
    {
        if ($user->role === 'proprietaire') {
            return response()->json(['error' => 'Impossible de supprimer le propriétaire'], 403);
        }

        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'Vous ne pouvez pas vous supprimer vous-même'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé avec succès']);
    }
}