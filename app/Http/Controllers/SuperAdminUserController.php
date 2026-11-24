<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SuperAdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(['client', 'prestataire', 'admin', 'super_admin'])],
        ]);

        $users = User::query()
            ->with('prestataireProfile')
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when(trim($filters['q'] ?? '') !== '', function ($query) use ($filters): void {
                $search = '%'.trim($filters['q']).'%';
                $query->where(fn ($nested) => $nested
                    ->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('phone', 'like', $search));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'actif' => $user->actif,
                'prestataire' => $user->prestataireProfile?->nom_salon,
                'inscrit_le' => $user->created_at?->format('d/m/Y'),
                'modifiable' => $user->role !== 'super_admin' && $user->id !== Auth::id(),
            ]);

        return Inertia::render('SuperAdmin/Utilisateurs', [
            'utilisateurs' => $users,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'role' => $filters['role'] ?? '',
            ],
            'summary' => [
                'total' => User::count(),
                'clients' => User::where('role', 'client')->count(),
                'professionnels' => User::where('role', 'prestataire')->count(),
                'suspendus' => User::where('actif', false)->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'super_admin' || $user->id === Auth::id(), 403);
        $validated = $request->validate([
            'actif' => ['required', 'boolean'],
        ]);

        $user->forceFill(['actif' => $validated['actif']])->save();

        return back()->with('success', $validated['actif']
            ? Libelle::message('compte_reactive', [], 'Le compte a été réactivé.')
            : Libelle::message('compte_suspendu', [], 'Le compte a été suspendu.'));
    }
}
