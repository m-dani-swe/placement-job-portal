<?php

namespace App\Services;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CandidateProfileService
{
    public function save(User $user, array $data): CandidateProfile
    {
        return DB::transaction(function () use ($user, $data) {
            $profile = $user->candidateProfile()->firstOrNew();
            $profile->fill(Arr::except($data, ['skill_ids', 'educations', 'experiences']))->save();

            if (array_key_exists('skill_ids', $data)) {
                $user->skills()->sync($data['skill_ids']);
            }

            foreach (['educations', 'experiences'] as $relation) {
                if (array_key_exists($relation, $data)) {
                    $profile->{$relation}()->delete();
                    $profile->{$relation}()->createMany($data[$relation]);
                }
            }

            return $profile->refresh();
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->skills()->detach();
            $user->candidateProfile()->delete();
        });
    }
}
