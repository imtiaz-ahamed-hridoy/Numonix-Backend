<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingStage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EarTrainingLevelController extends Controller
{
    /**
     * Valid FNH function tokens (case-sensitive), for patterns and functions.
     * The order is the ladder order the Functions tick boxes are shown (and so
     * saved) in: simple tokens, then the d# compounds.
     */
    public const FNH_TOKENS = [
        'T', 'T#', 'S', 'S#', 'D', 'D#', 'Db', 'd#', 'd#T', 'd#T#', 'd#S', 'd#S#', 'd#D', 'd#D#',
    ];

    /** Question types the app can build. which_flow is today's behaviour. */
    private const QUESTION_TYPES = ['which_flow', 'which_function', 'arc_close'];

    /** How an arc_close pattern is meant to end. null means any. */
    private const PATTERN_CLOSES = ['hard', 'soft', 'suspended'];

    public function index(EarTrainingStage $stage)
    {
        $levels = $stage->levels()->orderBy('level_number')->orderBy('id')->get();
        return view('backend.layouts.ear-training.levels.index', compact('stage', 'levels'));
    }

    public function create(EarTrainingStage $stage)
    {
        $functionTokens = self::FNH_TOKENS;
        return view('backend.layouts.ear-training.levels.create', compact('stage', 'functionTokens'));
    }

    public function store(Request $request, EarTrainingStage $stage)
    {
        $validated = $this->validateLevel($request);
        $stage->levels()->create($validated);

        return redirect()->route('admin.ear-training.levels.index', $stage)
            ->with('t-success', 'Level created successfully.');
    }

    public function edit(EarTrainingLevel $level)
    {
        $stage = $level->stage;
        $functionTokens = self::FNH_TOKENS;
        return view('backend.layouts.ear-training.levels.edit', compact('stage', 'level', 'functionTokens'));
    }

    public function update(Request $request, EarTrainingLevel $level)
    {
        $validated = $this->validateLevel($request);
        $level->update($validated);

        return redirect()->route('admin.ear-training.levels.index', $level->ear_training_stage_id)
            ->with('t-success', 'Level updated successfully.');
    }

    public function destroy(EarTrainingLevel $level)
    {
        $level->delete();

        return response()->json([
            't-success' => true,
            'message'   => 'Level deleted successfully.',
        ]);
    }

    private function validateLevel(Request $request): array
    {
        // Positions (in the rows as posted) of the patterns kept, so Close
        // choices can follow their rows when blank rows are dropped. Null when
        // the patterns did not arrive as rows. $postedRows is how many rows
        // were posted.
        $keptPositions = null;
        $postedRows = null;

        // Parse function_patterns
        if ($request->has('function_patterns')) {
            $fp = $request->input('function_patterns');
            $parsed = [];

            if (is_string($fp)) {
                $fp = trim($fp);
                if ($fp !== '') {
                    // First try to parse the entire input as a valid JSON array
                    $fullDecoded = json_decode($fp, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($fullDecoded)) {
                        $parsed = $fullDecoded;
                    } else {
                        $parseTokens = function($str) {
                            $tokens = explode(',', $str);
                            $result = [];
                            foreach ($tokens as $token) {
                                $t = trim($token);
                                if ($t === '' || strtolower($t) === 'null') {
                                    $result[] = null;
                                } else {
                                    $result[] = $t;
                                }
                            }
                            return $result;
                        };

                        if (preg_match_all('/\[(.*?)\]/', $fp, $matches)) {
                            foreach ($matches[1] as $inner) {
                                $cleanLine = str_replace(['"', "'"], '', $inner);
                                $parsed[] = $parseTokens($cleanLine);
                            }
                        } else {
                            $lines = explode("\n", $fp);
                            foreach ($lines as $line) {
                                $line = trim($line);
                                if ($line === '') continue;
                                
                                $lineDecoded = json_decode($line, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($lineDecoded)) {
                                    $result = [];
                                    foreach ($lineDecoded as $token) {
                                        if ($token === null || (is_string($token) && trim($token) === '')) {
                                            $result[] = null;
                                        } else {
                                            $result[] = is_string($token) ? trim($token) : $token;
                                        }
                                    }
                                    $parsed[] = $result;
                                } else {
                                    $cleanLine = str_replace(['"', "'", '[', ']'], '', $line);
                                    $parsed[] = $parseTokens($cleanLine);
                                }
                            }
                        }
                    }
                }
            } elseif (is_array($fp)) {
                // Handle dynamic UI array of arrays
                $keptPositions = [];
                $postedRows = 0;
                foreach ($fp as $row) {
                    if (is_array($row)) {
                        $position = $postedRows++;
                        $cleanedRow = [];
                        $isEmptyRow = true;
                        foreach ($row as $token) {
                            $t = is_string($token) ? trim($token) : $token;
                            if ($t === null || $t === '' || (is_string($t) && strtolower($t) === 'null')) {
                                $cleanedRow[] = null;
                            } else {
                                $cleanedRow[] = $t;
                                $isEmptyRow = false;
                            }
                        }
                        // Only keep the row if it contains at least one actual function token
                        if (!$isEmptyRow) {
                            $parsed[] = $cleanedRow;
                            $keptPositions[] = $position;
                        }
                    }
                }
            }

            $request->merge(['function_patterns' => empty($parsed) ? null : $parsed]);
        }

        // Did it come home? Each pattern has a Close choice (blank = any). The
        // choices arrive one per posted row, so keep the ones whose rows were
        // kept and tidy blanks to null. When the number of choices does not
        // match the rows posted, leave them alone and let validation say so.
        $closesMismatch = false;
        $closes = $request->input('pattern_closes');
        if (is_array($closes)) {
            $closes = array_map(
                fn ($c) => is_string($c) && trim($c) !== '' ? trim($c) : null,
                array_values($closes)
            );
            if ($keptPositions !== null) {
                if (count($closes) === $postedRows) {
                    $closes = array_map(fn ($pos) => $closes[$pos], $keptPositions);
                } else {
                    $closesMismatch = true;
                }
            }
            $request->merge(['pattern_closes' => $closes]);
        }

        // Which Function levels need a Functions list instead of patterns. The
        // level forms always send question_type; a request without it (a form
        // left open from before it existed, or another caller) keeps the
        // level's stored type and is validated as Which Flow.
        $isWhichFunction = $request->input('question_type') === 'which_function';
        $isArcClose = $request->input('question_type') === 'arc_close';
        $barLength = (int) $request->input('bar_length');

        $validated = $request->validate([
            'level_number' => 'required|integer|min:1',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_premium' => 'nullable|boolean',
            'guest_access_override' => 'nullable|in:Use Level Rule,Unlocked,Locked',
            
            // Generation parameters
            'exercise_type' => 'required|in:identify_function,identify_progression',
            'question_type' => ['nullable', Rule::in(self::QUESTION_TYPES)],
            'functions' => array_filter([
                Rule::requiredIf($isWhichFunction),
                'nullable',
                'array',
                $isWhichFunction ? 'min:2' : null,
            ]),
            'functions.*' => ['required', 'string', 'distinct', Rule::in(self::FNH_TOKENS)],
            'play_reference' => 'nullable|boolean',
            // Did it come home? needs at least one pattern; every other
            // question type keeps its four.
            'function_patterns' => $isArcClose
                ? 'required|array|min:1'
                : 'nullable|array|min:4',
            'function_patterns.*' => array_filter([
                'array',
                // An arc pattern is bar_length boxes plus one: the return on
                // (1), which must be filled.
                $isArcClose ? function ($attribute, $value, $fail) use ($barLength) {
                    $number = ((int) substr(strrchr($attribute, '.'), 1)) + 1;
                    if (! is_array($value) || count($value) !== $barLength + 1) {
                        $fail("Pattern {$number} needs " . ($barLength + 1) . " boxes: {$barLength} for the bar plus the return on (1).");
                    } elseif (end($value) === null) {
                        $fail("Pattern {$number}: the last box (the return on (1)) can't be empty.");
                    }
                } : null,
            ]),
            'function_patterns.*.*' => ['nullable', 'string', Rule::in(self::FNH_TOKENS)],
            // Close choices are checked for arc_close only; for any other type
            // they are ignored and saved as null.
            ...($isArcClose ? [
                'pattern_closes' => [
                    'nullable',
                    'array',
                    function ($attribute, $value, $fail) use ($request, $closesMismatch) {
                        $patterns = $request->input('function_patterns');
                        $rows = is_array($patterns) ? count($patterns) : 0;
                        if ($closesMismatch || (is_array($value) && count($value) !== $rows)) {
                            $fail('Close needs one choice for each pattern.');
                        }
                    },
                ],
                'pattern_closes.*' => ['nullable', 'string', Rule::in(self::PATTERN_CLOSES)],
            ] : []),
            'tempo_bpm' => 'required|integer|min:30|max:300',
            'midi_program' => 'required|integer|min:0|max:127',
            'chord_voicing' => 'required|in:block,arpeggiated',
            'chord_size' => 'required|in:3,4,5',
            'chord_purity' => 'required|in:pure,mixed,any',
            'answer_display' => 'required|in:leadership_only,with_influences',
            'chord_regularity' => 'required|in:regular,irregular,any',
            'bar_length' => 'required|integer|min:1|max:16',
            'closes_on_following_one' => 'nullable|boolean',
            'repetitions' => 'required|integer|min:1|max:10',
            'exercise_count' => 'required|integer|min:1|max:100',
            'question_text_override' => 'nullable|string|max:255',
            
            // Completion
            'completion_heading' => 'nullable|string|max:255',
            'completion_body' => 'nullable|string',
            'completion_footer' => 'nullable|string|max:255',
        ], [
            'function_patterns.*.*.in' => 'Invalid function token. Tokens are case-sensitive. Valid set: T, S, D, T#, S#, D#, d#, Db, d#T, d#S, d#D, d#T#, d#S#, d#D#, null.',
            'functions.required' => 'Which Function levels need a Functions list.',
            'functions.min' => 'Which Function levels need at least 2 functions.',
            'functions.*.in' => 'Invalid function token. Tokens are case-sensitive. Valid set: T, S, D, T#, S#, D#, d#, Db, d#T, d#S, d#D, d#T#, d#S#, d#D#.',
            'pattern_closes.*.in' => 'Close must be Any, Hard, Soft or Suspended.',
            'function_patterns.required' => 'Did it come home? levels need at least one pattern.',
            'functions.*.distinct' => 'Each function may only be listed once.',
        ]);

        $validated['is_active'] = (bool) $request->input('is_active');
        $validated['closes_on_following_one'] = $request->has('closes_on_following_one');

        // Play Reference is a checkbox: unticked sends nothing, so on a Which
        // Function save it becomes false. Which Flow saves leave the stored
        // value alone: the box is hidden there, and a form left open from before
        // it existed has no such field and must not switch it off.
        if ($isWhichFunction) {
            $validated['play_reference'] = $request->has('play_reference');
        } else {
            unset($validated['play_reference']);
        }

        // Did it come home? Ask how it closed, and how each pattern ends. Only
        // an arc_close save keeps them; any other type saves false and null.
        if ($isArcClose) {
            $validated['ask_close_detail'] = $request->has('ask_close_detail');
            $validated['pattern_closes'] = $validated['pattern_closes'] ?? null;
        } else {
            $validated['ask_close_detail'] = false;
            $validated['pattern_closes'] = null;
        }
        $validated['guest_access_override'] = $validated['guest_access_override'] ?? 'Use Level Rule';

        // Sync is_premium with guest_access_override for dynamic consistency
        // If admin explicitly locks/unlocks via override, force is_premium accordingly
        if ($validated['guest_access_override'] === 'Locked') {
            $validated['is_premium'] = true;
        } elseif ($validated['guest_access_override'] === 'Unlocked') {
            $validated['is_premium'] = false;
        } else {
            // Use Level Rule -> respect the checkbox
            $validated['is_premium'] = $request->has('is_premium');
        }
        
        return $validated;
    }
}
