<?php

namespace App\Repositories;

use App\Models\EarTrainingLevel;
use App\Repositories\Interfaces\EarTrainingLevelRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository implementation for ear training level data access.
 */
class EarTrainingLevelRepository implements EarTrainingLevelRepositoryInterface
{
    public function findOrFail(int $id): EarTrainingLevel
    {
        return EarTrainingLevel::findOrFail($id);
    }

    public function getPublishedLevels(): Collection
    {
        return EarTrainingLevel::where('status', 'published')
            ->orderBy('id', 'ASC')
            ->with(['quizzes' => function ($q) {
                $q->where('status', 'published')
                    ->withCount('questions');
            }])
            ->get();
    }

    public function getNextLevel(int $currentId): ?EarTrainingLevel
    {
        return EarTrainingLevel::where('status', 'published')
            ->where('id', '>', $currentId)
            ->orderBy('id', 'ASC')
            ->first();
    }

    public function getPositionInDifficulty(EarTrainingLevel $level): int
    {
        return EarTrainingLevel::where('status', 'published')
            ->where('level', $level->level)
            ->where('id', '<=', $level->id)
            ->count();
    }
}
