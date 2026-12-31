<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\CandidateProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CandidateSearchService
{
    /** Only active candidates who chose to be searchable are ever returned. */
    public function search(array $filters): LengthAwarePaginator
    {
        $keyword = trim($filters['keyword'] ?? '');

        return CandidateProfile::query()
            ->where('visibility', 'searchable')
            ->whereHas('user', fn (Builder $user) => $user->where('role', UserRole::Candidate)->where('status', UserStatus::Active))
            ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query->where('city', $city))
            ->when($filters['min_experience'] ?? null, fn (Builder $query, $years) => $query->where('experience_years', '>=', $years))
            ->when($filters['skills'] ?? [], function (Builder $query, array $skills) {
                // A candidate must have every selected skill.
                foreach ($skills as $skill) {
                    $query->whereHas('user.skills', fn (Builder $match) => $match->whereKey($skill));
                }
            })
            ->when($keyword !== '', function (Builder $query) use ($keyword) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';

                $query->where(fn (Builder $match) => $match
                    ->whereRaw("headline like ? escape '!'", [$like])
                    ->orWhereRaw("bio like ? escape '!'", [$like])
                    ->orWhereHas('user', fn (Builder $user) => $user->whereRaw("name like ? escape '!'", [$like])));
            })
            ->with('user.skills')
            ->orderByDesc('experience_years')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();
    }
}
