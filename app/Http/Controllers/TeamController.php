<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeamRequest;
use App\Http\Requests\UpdateTeamRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeamController extends Controller
{
    /**
     * Display a paginated listing of teams with optional search.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $teams = Team::query()
            ->with('captain')
            ->withCount('members')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('tag', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('teams.index', compact('teams', 'search'));
    }

    /**
     * Show the form for creating a new team.
     */
    public function create(): View
    {
        return view('teams.create');
    }

    /**
     * Store a newly created team and attach the creator as captain.
     */
    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('logo');
        $data['captain_id'] = auth()->id();

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('team-logos', 'public');
        }

        $team = DB::transaction(function () use ($data) {
            $team = Team::create($data);
            $team->members()->attach(auth()->id(), ['role' => 'captain']);

            return $team;
        });

        return redirect()
            ->route('teams.show', $team)
            ->with('status', 'team-created');
    }

    /**
     * Display the specified team with its captain and ordered members.
     */
    public function show(Team $team): View
    {
        $team->load([
            'captain',
            'members' => fn ($query) => $query
                ->orderByRaw("CASE WHEN team_user.role = 'captain' THEN 0 ELSE 1 END")
                ->orderBy('name'),
        ]);

        return view('teams.show', compact('team'));
    }

    /**
     * Show the form for editing the specified team.
     */
    public function edit(Team $team): View
    {
        $this->authorize('update', $team);

        return view('teams.edit', compact('team'));
    }

    /**
     * Update the specified team in storage.
     */
    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('update', $team);

        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            if ($team->logo && Storage::disk('public')->exists($team->logo)) {
                Storage::disk('public')->delete($team->logo);
            }

            $data['logo'] = $request->file('logo')->store('team-logos', 'public');
        }

        $team->update($data);

        return redirect()
            ->route('teams.show', $team)
            ->with('status', 'team-updated');
    }

    /**
     * Remove the specified team from storage.
     */
    public function destroy(Team $team): RedirectResponse
    {
        $this->authorize('delete', $team);

        if ($team->logo && Storage::disk('public')->exists($team->logo)) {
            Storage::disk('public')->delete($team->logo);
        }

        $team->delete();

        return redirect()
            ->route('teams.index')
            ->with('status', 'team-deleted');
    }

    /**
     * Add a member to the team by email.
     */
    public function addMember(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('addMember', $team);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($team->members()->where('user_id', $user->id)->exists()) {
            return back()->withErrors([
                'email' => __('Este usuario ya pertenece al equipo.'),
            ]);
        }

        $team->members()->attach($user->id, ['role' => 'member']);

        return redirect()
            ->route('teams.show', $team)
            ->with('status', 'member-added');
    }

    /**
     * Remove a member from the team.
     */
    public function removeMember(Team $team, User $user): RedirectResponse
    {
        $this->authorize('removeMember', $team);

        if ($user->id === $team->captain_id) {
            return back()->withErrors([
                'member' => __('No puedes expulsar al capitán del equipo.'),
            ]);
        }

        $team->members()->detach($user->id);

        return redirect()
            ->route('teams.show', $team)
            ->with('status', 'member-removed');
    }

    /**
     * Allow an authenticated non-captain member to leave the team.
     */
    public function leave(Team $team): RedirectResponse
    {
        $user = auth()->user();

        if ($user->id === $team->captain_id) {
            return back()->withErrors([
                'member' => __('El capitán no puede abandonar el equipo.'),
            ]);
        }

        $team->members()->detach($user->id);

        return redirect()
            ->route('teams.index')
            ->with('status', 'team-left');
    }
}
