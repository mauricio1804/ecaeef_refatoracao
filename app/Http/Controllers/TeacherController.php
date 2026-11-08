<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeacherRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherController extends Controller
{
    /**
     * Display the teachers settings page.
     */
    public function index(): View
    {
        $teachers = User::query()
            ->orderByRaw('deactivated_at IS NOT NULL') // ativos primeiro
            ->latest()
            ->paginate(10);

        return view('pages.settings.teachers', compact('teachers'));
    }

    /**
     * Store a newly created teacher.
     */
    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()
            ->route('teachers.index')
            ->with('status', 'Professor cadastrado com sucesso.');
    }

    /**
     * Promote a teacher to administrator, or the other way around (administrators only, via route middleware).
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(User::roles()))],
        ]);

        // Evita que um administrador tire o próprio acesso (e que a clínica fique sem nenhum administrador).
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'role' => 'Você não pode alterar o perfil da sua própria conta. Peça a outro administrador.',
            ]);
        }

        $user->update(['role' => $validated['role']]);

        return redirect()
            ->route('teachers.index', $request->only('page'))
            ->with('status', "{$user->name} agora é ".mb_strtolower(User::roles()[$validated['role']]).'.');
    }

    /**
     * Block the account from signing in, keeping all its history. Administrators only, via route middleware.
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages([
                'account' => 'Você não pode desativar a sua própria conta. Peça a outro administrador.',
            ]);
        }

        if ($user->isActive()) {
            $user->update(['deactivated_at' => now()]);
        }

        return redirect()
            ->route('teachers.index', $request->only('page'))
            ->with('status', "A conta de {$user->name} foi desativada. Os alunos dela continuam vinculados até serem transferidos.");
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $user->update(['deactivated_at' => null]);

        return redirect()
            ->route('teachers.index', $request->only('page'))
            ->with('status', "A conta de {$user->name} foi reativada.");
    }
}
