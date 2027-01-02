<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The shared skill list. Admins only, enforced by the route group. */
class SkillController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Skills', [
            'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:skills,name']]);
        $skill = Skill::create($data);
        $audit->record($request->user(), 'admin.skill_added', $skill, $data);

        return back()->with('success', 'Skill added.');
    }

    public function destroy(Request $request, Skill $skill, AuditLogger $audit): RedirectResponse
    {
        $audit->record($request->user(), 'admin.skill_removed', $skill, ['name' => $skill->name]);
        // The pivot rows go with it through the foreign keys.
        $skill->delete();

        return back()->with('success', 'Skill removed.');
    }
}
