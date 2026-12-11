<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    /** Adds an existing user to the project by e-mail. */
    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']], [
            'email.exists' => 'No user with this e-mail has an account yet.',
        ]);

        $user = User::where('email', $data['email'])->firstOrFail();
        if ($project->hasMember($user)) {
            throw ValidationException::withMessages(['email' => 'This user is already a member.']);
        }
        $project->members()->attach($user);

        return back()->with('success', "{$user->name} was added to the project.");
    }

    public function destroy(Project $project, User $user): RedirectResponse
    {
        $this->authorize('manageMembers', $project);

        if ($user->id === $project->owner_id) {
            throw ValidationException::withMessages(['member' => 'The owner cannot be removed.']);
        }

        $project->members()->detach($user);
        // Their open tasks in this project become unassigned.
        $project->tasks()->where('assignee_id', $user->id)->update(['assignee_id' => null]);

        return back()->with('success', "{$user->name} was removed from the project.");
    }
}
