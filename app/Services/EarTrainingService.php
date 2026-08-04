<?php

namespace App\Services;

use App\Models\EarTrainingAttempt;
use App\Models\EarTrainingQuiz;
use App\Models\GuestDevice;
use App\Models\User;
use App\Repositories\Interfaces\EarTrainingAttemptRepositoryInterface;
use App\Repositories\Interfaces\EarTrainingLevelRepositoryInterface;
use App\Repositories\Interfaces\EarTrainingQuestionRepositoryInterface;
use App\Repositories\Interfaces\EarTrainingQuizRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Service layer for Ear Training domain.
 *
 * Orchestrates level, quiz, and question retrieval, quiz submission with
 * answer scoring, progress tracking, and tonic root hint lookups.
 */
class EarTrainingService
{
    public function __construct(
        private EarTrainingLevelRepositoryInterface $levelRepository,
        private EarTrainingQuizRepositoryInterface $quizRepository,
        private EarTrainingQuestionRepositoryInterface $questionRepository,
        private EarTrainingAttemptRepositoryInterface $attemptRepository,
    ) {}

    /**
     * Retrieve all published ear-training levels with per-user/guest progress,
     * accuracy, best scores, and access-gating information.
     *
     * @param  User|null  $user
     * @param  GuestDevice|null  $guestDevice
     * @return array{overall_progress: array, levels: array}
     */
    public function getLevels($user, $guestDevice): array
    {
        $levels = $this->levelRepository->getPublishedLevels();

        $totalQuestionsOverall = $levels->sum(fn ($level) => $level->quizzes->sum('questions_count'));

        $allAttempts = $this->getAttemptsForUser($user, $guestDevice);

        // Compute overall progress
        $attemptsByQuiz = $allAttempts->groupBy('ear_training_quiz_id');
        $overallCompleted = 0;
        foreach ($attemptsByQuiz as $quizAttempts) {
            $completed = $quizAttempts->where('status', 'completed');
            if ($completed->isNotEmpty()) {
                $bestQuiz = $completed->sortByDesc('score')->first();
                $overallCompleted += (int) ($bestQuiz->attempted_questions ?: $bestQuiz->total_questions);
            }
        }

        $levelIndex = 0;
        $difficultyPositions = [];

        $levelsData = $levels->map(function ($level) use ($allAttempts, $user, &$difficultyPositions, &$levelIndex) {
            $levelIndex++;

            $difficulty = strtolower($level->level ?? '');
            $difficultyPositions[$difficulty] = ($difficultyPositions[$difficulty] ?? 0) + 1;
            $positionInDifficulty = $difficultyPositions[$difficulty];

            $levelQuizzes = $level->quizzes;
            $levelQuizIds = $levelQuizzes->pluck('id')->toArray();
            $totalQuizzes = $levelQuizzes->count();
            $totalExercises = $levelQuizzes->sum('questions_count');

            $levelAttempts = $allAttempts->whereIn('ear_training_quiz_id', $levelQuizIds);

            [$totalCorrect, $totalAttemptedAcross, $quizBestScores, $completedQuizCount, $exercisesCompleted]
                = $this->computeBestAttemptStats($levelQuizIds, $levelAttempts);

            $accuracy = $totalAttemptedAcross > 0 ? round(($totalCorrect / $totalAttemptedAcross) * 100) : 0;
            $bestScore = ! empty($quizBestScores) ? (int) max($quizBestScores) : null;
            $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;
            $hasFinishedAttempt = $completedQuizCount > 0;
            $lastPractised = $levelAttempts->max('updated_at');

            $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

            $rawPremium = $level->getRawOriginal('is_premium');
            $isPremiumFlag = $rawPremium !== null
                ? (bool) $level->is_premium
                : ContentAccessConfig::isEarTrainingLevelPremium($difficulty);

            return [
                // ── Existing keys — DO NOT change (app already depends on these) ──
                'id'                  => $level->id,
                'name'                => $level->level,
                'level'               => $level->level,
                'subtitle'            => $level->short_description,
                'short_description'   => $level->short_description,
                'description'         => $level->description,
                'icon'                => $level->icon,
                'level_number'        => $levelIndex,
                'is_premium'          => $isPremiumFlag,
                'is_locked'           => $access['is_locked'],
                'lock_reason'         => $access['lock_reason'],
                'is_guest_accessible' => $access['is_guest_accessible'],
                'hide_sublisting'     => $access['hide_sublisting'],
                'accuracy'            => $accuracy,
                'exercises_completed' => $exercisesCompleted,
                'total_exercises'     => $totalExercises,
                'quizzes_completed'   => $completedQuizCount,
                'total_quizzes'       => $totalQuizzes,
                'bestScore'           => $bestScoreOutOf10,
                'passed'              => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'       => $lastPractised ? $lastPractised->toIso8601String() : null,
                'status'              => $access['is_locked']
                    ? 'locked'
                    : ($hasFinishedAttempt ? 'practised' : 'not-started'),

                // ── New Stage config keys (automated model — APPEND ONLY) ──
                'accent_colour'       => $level->accent_colour,
                'patterns_label'      => $level->patterns_label,
                'next_stage_teaser'   => $level->next_stage_teaser,
                'sort_order'          => $level->sort_order ?? 0,
            ];
        })->all();

        $overallPercent = $totalQuestionsOverall > 0
            ? (int) round(($overallCompleted / $totalQuestionsOverall) * 100)
            : 0;

        return [
            'overall_progress' => [
                'answered' => $overallCompleted,
                'total' => $totalQuestionsOverall,
                'percent' => $overallPercent,
            ],
            'levels' => $levelsData,
        ];
    }

    /**
     * Retrieve quizzes belonging to a given ear-training level, including
     * per-quiz attempt stats, best scores, and accuracy.
     *
     * @return array{level_progress: array, quizzes: array}
     *
     * @throws HttpException 403 if the level is locked for the user.
     */
    public function getQuizzesByLevel(int $levelId, $user, $guestDevice): array
    {
        $level = $this->levelRepository->findOrFail($levelId);

        $positionInDifficulty = $this->levelRepository->getPositionInDifficulty($level);
        $access = ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);

        if ($access['is_locked']) {
            throw new HttpException(403, 'This level requires a subscription to access.', null, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $quizzes = $this->quizRepository->getPublishedByLevel($levelId);
        $quizIds = $quizzes->pluck('id');

        $allAttempts = $this->getAttemptsForUser($user, $guestDevice)
            ->whereIn('ear_training_quiz_id', $quizIds->toArray())
            ->groupBy('ear_training_quiz_id');

        $quizNumbers = $quizIds->values()->mapWithKeys(fn ($id, $idx) => [$id => $idx + 1]);

        $isLevelPremium = $level->is_premium === true
            || ContentAccessConfig::isEarTrainingLevelPremium(strtolower($level->level ?? ''));

        $quizzesData = $quizzes->map(function ($quiz) use ($allAttempts, $isLevelPremium, $level, $quizNumbers) {
            $quizAttempts = $allAttempts->get($quiz->id, collect());
            $completedAttempts = $quizAttempts->where('status', 'completed');
            $hasFinishedAttempt = $completedAttempts->isNotEmpty();

            $bestScore = $completedAttempts->max('score');
            $bestAttempt = $completedAttempts->sortByDesc('score')->first();
            $lastPractised = $quizAttempts->max('updated_at');
            $totalAttempts = $quizAttempts->count();
            $completedCount = $completedAttempts->count();

            $accuracy = 0;
            if ($bestAttempt) {
                $denominator = (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                if ($denominator > 0) {
                    $accuracy = (int) round(($bestAttempt->correct_answers / $denominator) * 100);
                }
            }

            $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;
            $latestAttempt = $quizAttempts->sortByDesc('id')->first();
            $latestScoreOutOf10 = $latestAttempt ? (int) round($latestAttempt->score / 10) : 0;

            return [
                // ── Existing keys — DO NOT change (app already depends on these) ──
                'id'                 => $quiz->id,
                'title'              => $quiz->title,
                'subtitle'           => $quiz->description,
                'description'        => $quiz->description,
                'level_id'           => $level->id,
                'level_name'         => $level->level,
                'quiz_number'        => $quizNumbers[$quiz->id],
                'is_premium'         => $isLevelPremium,
                'is_locked'          => false,
                'lock_reason'        => null,
                'exercises'          => $quiz->questions_count,
                'total_attempts'     => $totalAttempts,
                'completed_attempts' => $completedCount,
                'accuracy'           => $accuracy,
                'last_attempted_at'  => $lastPractised ? $lastPractised->toIso8601String() : null,
                'status'             => $hasFinishedAttempt ? 'practised' : 'not-started',
                'bestScore'          => $bestScoreOutOf10,
                'passed'             => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'lastPractised'      => $lastPractised ? $lastPractised->toIso8601String() : null,
                'score'              => $latestScoreOutOf10,

                // ── New engine contract keys (automated model — APPEND ONLY) ──
                'exercise_count'          => $quiz->exercise_count ?? 10,
                'exercise_type'           => $quiz->exercise_type ?? 'identify_function',
                'function_patterns'       => $quiz->function_patterns ?? [],
                'tempo_bpm'               => $quiz->tempo_bpm ?? 80,
                'midi_program'            => $quiz->midi_program ?? 0,
                'chord_voicing'           => $quiz->chord_voicing ?? 'block',
                'chord_size'              => $quiz->chord_size ?? '3',
                'chord_purity'            => $quiz->chord_purity ?? 'pure',
                'answer_display'          => $quiz->answer_display ?? 'leadership_only',
                'chord_regularity'        => $quiz->chord_regularity ?? 'regular',
                'bar_length'              => $quiz->bar_length ?? 4,
                'closes_on_following_one' => (bool) ($quiz->closes_on_following_one ?? false),
                'repetitions'             => $quiz->repetitions ?? 1,
                'question_text_override'  => $quiz->question_text_override,
                'completion_heading'      => $quiz->completion_heading,
                'completion_body'         => $quiz->completion_body,
                'completion_footer'       => $quiz->completion_footer,
            ];
        })->all();

        $practisedCount = collect($quizzesData)->where('status', 'practised')->count();
        $totalQuizzes = count($quizzesData);
        $levelPercent = $totalQuizzes > 0 ? (int) round(($practisedCount / $totalQuizzes) * 100) : 0;

        return [
            'level_progress' => [
                'practised' => $practisedCount,
                'total' => $totalQuizzes,
                'percent' => $levelPercent,
                'progress_text' => $practisedCount.' of '.$totalQuizzes.' practised',
            ],
            'quizzes' => array_values($quizzesData),
        ];
    }

    /**
     * Retrieve all questions for a given ear-training quiz.
     *
     * @return array<int, array>
     */
    public function getQuestionsByQuiz(int $quizId): array
    {
        $this->quizRepository->findOrFail($quizId);

        $questions = $this->questionRepository->getByQuizId($quizId);

        return $questions->map(fn ($q) => [
            'id' => $q->id,
            'ear_training_quiz_id' => $q->ear_training_quiz_id,
            'question_text' => $q->question_text,
            'audio_url' => $q->audio_url,
            'options' => $q->options,
            'tonic_root_hint' => strip_tags((string) ($q->tonic_root_hint ?? '')),
            'tonic_root_hint_description' => $q->tonic_root_hint_description,
            'correct_answer' => $q->correct_answer,
            'correct_answer_description' => $q->correct_answer_description,
        ])->all();
    }

    /**
     * Submit answers for an ear-training quiz, score them, persist the attempt,
     * and return the result with per-question feedback and level progress.
     *
     * @return array{result: array, results: array, next_quiz_id: int|null, level_progress: array}
     *
     * @throws HttpException 403 if the quiz level is locked.
     */
    public function submitQuiz(int $quizId, array $validated, $user, Request $request): array
    {
        $quiz = $this->quizRepository->findWithLevelAndQuestions($quizId);

        $access = $this->getQuizAccess($quiz, $user);
        if ($access['is_locked']) {
            throw new HttpException(403, 'This level requires a subscription to access.', null, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        $questions = $quiz->questions->keyBy('id');
        $totalQuestions = $questions->count();
        $correctAnswers = 0;
        $wrongAnswers = 0;
        $attemptedQuestions = 0;
        $results = [];

        foreach ($validated['answers'] as $submitted) {
            $questionId = (int) $submitted['question_id'];
            $question = $questions->get($questionId);

            if (! $question) {
                continue;
            }

            $userAnswer = $this->normalizeAnswer($submitted['answer'] ?? null);
            $hasAnswer = $userAnswer !== null && $userAnswer !== '';
            $isCorrect = $hasAnswer && $this->isAnswerCorrect($userAnswer, $question->correct_answer);

            if ($hasAnswer) {
                $attemptedQuestions++;
                if ($isCorrect) {
                    $correctAnswers++;
                } else {
                    $wrongAnswers++;
                }
            }

            $results[] = [
                'question_id' => $questionId,
                'user_answer' => $userAnswer,
                'is_correct' => $isCorrect,
                'correct_answer' => $question->correct_answer,
                'correct_answer_description' => $question->correct_answer_description,
            ];
        }

        $score = $totalQuestions > 0 ? (int) round(($correctAnswers / $totalQuestions) * 100) : 0;
        $accuracy = $attemptedQuestions > 0 ? (int) round(($correctAnswers / $attemptedQuestions) * 100) : 0;

        $attemptData = [
            'ear_training_quiz_id' => (int) $quiz->id,
            'total_questions' => $totalQuestions,
            'attempted_questions' => $attemptedQuestions,
            'correct_answers' => $correctAnswers,
            'answered_question_ids' => collect($validated['answers'])
                ->pluck('question_id')
                ->filter(fn ($id) => $questions->has((int) $id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all(),
            'current_question_index' => $totalQuestions,
            'score' => $score,
            'status' => 'completed',
        ];

        $guestDevice = null;

        if ($user) {
            $attemptData['user_id'] = $user->id;
        } else {
            $guestDevice = $this->getGuestDevice($request);
            if ($guestDevice) {
                $attemptData['guest_device_id'] = $guestDevice->id;
                $attemptData['guest_fingerprint'] = $guestDevice->guest_fingerprint;
                $guestDevice->markActivity();
            }
        }

        $attempt = $this->attemptRepository->create($attemptData);

        $allCompletedForQuiz = $this->getAttemptsForUser($user, $guestDevice)
            ->where('ear_training_quiz_id', (int) $quiz->id)
            ->where('status', 'completed');

        $bestScore = $allCompletedForQuiz->max('score');
        $totalAttempts = $this->getAttemptsForUser($user, $guestDevice)
            ->where('ear_training_quiz_id', (int) $quiz->id)
            ->count();
        $bestScoreOutOf10 = $bestScore !== null ? (int) round($bestScore / 10) : null;
        $scoreOutOf10 = (int) round($score / 10);

        $nextQuiz = $this->quizRepository->getNextQuiz($quiz->id, $quiz->ear_training_level_id);

        return [
            'result' => [
                'quiz_id' => $quiz->id,
                'attempt_id' => $attempt->id,
                'total_attempts' => $totalAttempts,
                'score' => $scoreOutOf10,
                'raw_score' => $score,
                'bestScore' => $bestScoreOutOf10,
                'raw_bestScore' => $bestScore,
                'passed' => $bestScoreOutOf10 !== null && $bestScoreOutOf10 >= 8,
                'correct_answers' => $correctAnswers,
                'wrong_answers' => $wrongAnswers,
                'total_questions' => $totalQuestions,
                'attempted_questions' => $attemptedQuestions,
                'accuracy' => $accuracy,
                'summary_text' => 'You answered '.$correctAnswers.' out of '.$totalQuestions.' correctly',
                'is_guest' => $user === null,
            ],
            'results' => $results,
            'next_quiz_id' => $nextQuiz?->id,
            'level_progress' => $this->levelProgressPayload($quiz->ear_training_level_id, $user, $guestDevice),
        ];
    }

    /**
     * Retrieve the tonic root hint for a given question.
     *
     * @return array{tonic_root_hint: string, tonic_root_hint_description: string|null}
     *
     * @throws HttpException 403 if the question's quiz level is locked.
     */
    public function getTonicRootHint(int $questionId, $user): array
    {
        $question = $this->questionRepository->findOrFail($questionId);

        $access = $this->getQuizAccess($question->quiz, $user);
        if ($access['is_locked']) {
            throw new HttpException(403, 'This level requires a subscription to access.', null, [
                'lock_reason' => $access['lock_reason'],
            ]);
        }

        return [
            'tonic_root_hint' => strip_tags((string) ($question->tonic_root_hint ?? '')),
            'tonic_root_hint_description' => $question->tonic_root_hint_description,
        ];
    }

    /**
     * Build a "level complete" summary payload after a user finishes all quizzes
     * in a given ear-training level.
     *
     * @return array{title: string, level: array, description: array, stats: array, actions: array, motivational_quote: array}
     */
    public function getLevelComplete(int $levelId, $user, $guestDevice): array
    {
        $level = $this->levelRepository->findOrFail($levelId);

        $quizzes = $this->quizRepository->getPublishedByLevel($level->id);
        $quizIds = $quizzes->pluck('id')->toArray();

        $allAttempts = $this->getAttemptsForUser($user, $guestDevice)->whereIn('ear_training_quiz_id', $quizIds);

        $totalQuestions = $quizzes->sum('questions_count');
        $totalHints = $allAttempts->sum(fn ($a) => (int) $a->total_hints_used);

        [$totalCorrect, $totalAttemptedAcross] = $this->computeBestAttemptStats($quizIds, $allAttempts);

        $accuracy = $totalAttemptedAcross > 0 ? round(($totalCorrect / $totalAttemptedAcross) * 100) : 0;

        $nextLevel = $this->levelRepository->getNextLevel($level->id);

        $levelLabel = ucfirst($level->level);

        $defaultDescription = [
            'You have worked through every exercise at this stage. Your ear is building its vocabulary of functional motion -- T, S, and D are becoming sounds you recognise, not just labels you read.',
            'This kind of hearing deepens with repetition. Come back and run these exercises again -- each pass strengthens the instinct.',
        ];

        $description = $defaultDescription;
        if (! empty($level->completion_description)) {
            $parsed = array_filter(array_map('trim', explode('|', $level->completion_description)));
            if (! empty($parsed)) {
                $description = array_values($parsed);
            }
        }

        $title = $level->completion_title ?: 'Level complete';
        $quote = $level->motivational_quote ?: 'Accuracy measures answers. Awareness measures growth. Both matter -- one you can track, the other you will feel.';

        return [
            'title' => $title,
            'level' => [
                'id' => $level->id,
                'name' => $levelLabel,
                'label' => $levelLabel.' Level',
            ],
            'description' => $description,
            'stats' => [
                [
                    'key' => 'accuracy',
                    'value' => $accuracy.'%',
                    'label' => 'ACCURACY',
                ],
                [
                    'key' => 'correct',
                    'value' => $totalCorrect.'/'.$totalQuestions,
                    'label' => 'CORRECT',
                ],
                [
                    'key' => 'hints',
                    'value' => (string) $totalHints,
                    'label' => 'HINTS',
                ],
            ],
            'actions' => [
                [
                    'key' => 'repeat_level',
                    'label' => 'Repeat Level',
                    'icon' => 'refresh',
                    'style' => 'outline',
                    'api_endpoint' => '/ear-training/levels/quizzes/'.$level->id,
                    'method' => 'GET',
                ],
                [
                    'key' => 'next_level',
                    'label' => 'Next Level →',
                    'icon' => 'arrow_forward',
                    'style' => 'primary',
                    'api_endpoint' => $nextLevel ? '/ear-training/levels/quizzes/'.$nextLevel->id : null,
                    'method' => 'GET',
                    'is_available' => $nextLevel !== null,
                    'next_level_id' => $nextLevel?->id,
                ],
            ],
            'motivational_quote' => [
                'text' => $quote,
            ],
        ];
    }

    /* ------------------------------------------------------------------
     * Private Helpers
     * ----------------------------------------------------------------*/

    /**
     * Extract the guest device from the request input (injected by middleware).
     */
    private function getGuestDevice(Request $request): ?GuestDevice
    {
        return $request->input('_guest_device');
    }

    /**
     * Retrieve all ear-training attempts for the authenticated user or guest device.
     *
     * @param  User|null  $user
     * @param  GuestDevice|null  $guestDevice
     * @return Collection<int, EarTrainingAttempt>
     */
    private function getAttemptsForUser($user, $guestDevice = null): Collection
    {
        if ($user) {
            return $this->attemptRepository->getAttemptsForUser($user->id);
        }

        if ($guestDevice) {
            return $this->attemptRepository->getAttemptsForGuest($guestDevice->id);
        }

        return collect();
    }

    /**
     * Compute aggregated best-attempt stats across a set of quiz IDs.
     *
     * @param  array<int>  $quizIds
     * @param  Collection<int, EarTrainingAttempt>  $allAttempts
     * @return array{0: int, 1: int, 2: array, 3: int, 4: int} [totalCorrect, totalAttemptedAcross, quizBestScores, completedQuizCount, exercisesCompleted]
     */
    private function computeBestAttemptStats(array $quizIds, Collection $allAttempts): array
    {
        $quizAttemptsGrouped = $allAttempts->groupBy('ear_training_quiz_id');

        $totalCorrect = 0;
        $totalAttemptedAcross = 0;
        $quizBestScores = [];
        $completedQuizCount = 0;
        $exercisesCompleted = 0;

        foreach ($quizIds as $qId) {
            $qAttempts = $quizAttemptsGrouped->get($qId, collect());
            $completed = $qAttempts->where('status', 'completed');

            if ($completed->isNotEmpty()) {
                $bestAttempt = $completed->sortByDesc('score')->first();

                $completedQuizCount++;
                $exercisesCompleted += (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                $totalCorrect += (int) $bestAttempt->correct_answers;
                $totalAttemptedAcross += (int) ($bestAttempt->attempted_questions ?: $bestAttempt->total_questions);
                $quizBestScores[] = (int) $bestAttempt->score;
            }
        }

        return [$totalCorrect, $totalAttemptedAcross, $quizBestScores, $completedQuizCount, $exercisesCompleted];
    }

    /**
     * Determine whether a quiz's parent level is accessible for the given user.
     *
     * @return array{is_locked: bool, lock_reason: string|null, is_guest_accessible: bool, hide_sublisting: bool}
     */
    private function getQuizAccess(EarTrainingQuiz $quiz, $user): array
    {
        $level = $quiz->level ?: $this->levelRepository->findOrFail($quiz->ear_training_level_id);
        $positionInDifficulty = $this->levelRepository->getPositionInDifficulty($level);

        return ContentAccessConfig::isEarTrainingLevelAccessible($level, $user, $positionInDifficulty);
    }

    /**
     * Build a lightweight progress summary for a given ear-training level.
     *
     * @return array{practised: int, total: int, percent: int, progress_text: string}
     */
    private function levelProgressPayload(int $levelId, $user, $guestDevice = null): array
    {
        $quizzes = $this->quizRepository->getPublishedByLevel($levelId);
        $quizIds = $quizzes->pluck('id');

        $total = $quizIds->count();

        $completedQuizCount = $this->getAttemptsForUser($user, $guestDevice)
            ->whereIn('ear_training_quiz_id', $quizIds->toArray())
            ->where('status', 'completed')
            ->pluck('ear_training_quiz_id')
            ->unique()
            ->count();

        $percent = $total > 0 ? (int) round(($completedQuizCount / $total) * 100) : 0;

        return [
            'practised' => $completedQuizCount,
            'total' => $total,
            'percent' => $percent,
            'progress_text' => $completedQuizCount.'/'.$total.' practised',
        ];
    }

    /**
     * Normalize a raw answer value: decode JSON strings to arrays.
     *
     * @param  mixed  $answer
     * @return mixed
     */
    private function normalizeAnswer($answer)
    {
        if ($answer === null) {
            return null;
        }

        if (is_string($answer)) {
            $decoded = json_decode($answer, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $answer;
    }

    /**
     * Recursively normalize a value for comparison (strings → normalized arrays).
     *
     * @param  mixed  $value
     * @return array|string
     */
    private function normalizeComparable($value)
    {
        $value = $this->normalizeAnswer($value);

        if (! is_array($value)) {
            return (string) $value;
        }

        return array_map(function ($item) {
            return is_array($item) ? $this->normalizeComparable($item) : (string) $item;
        }, array_values($value));
    }

    /**
     * Determine whether a user-submitted answer matches the expected correct answer.
     * Supports string, array, and mixed-type comparisons.
     *
     * @param  mixed  $userAnswer
     * @param  mixed  $correctAnswer
     */
    private function isAnswerCorrect($userAnswer, $correctAnswer): bool
    {
        $userAnswer = $this->normalizeAnswer($userAnswer);
        $correctAnswer = $this->normalizeAnswer($correctAnswer);

        if (! is_array($userAnswer) && is_array($correctAnswer)) {
            return in_array((string) $userAnswer, array_map('strval', $correctAnswer), true);
        }

        if (is_array($userAnswer) || is_array($correctAnswer)) {
            return $this->normalizeComparable($userAnswer) === $this->normalizeComparable($correctAnswer);
        }

        return (string) $userAnswer === (string) $correctAnswer;
    }
}
