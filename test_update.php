<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\EarTrainingLevel;
use Illuminate\Http\Request;

$level = EarTrainingLevel::first();
echo "Before update: " . json_encode($level->function_patterns) . "\n";

$request = Request::create('/dummy', 'POST', [
    'function_patterns' => "T, null, S, null\nT, null, S, T",
    'level_number' => 1,
    'exercise_type' => 'identify_function',
    'tempo_bpm' => 80,
    'midi_program' => 0,
    'chord_voicing' => 'block',
    'chord_size' => '3',
    'chord_purity' => 'pure',
    'answer_display' => 'leadership_only',
    'chord_regularity' => 'regular',
    'bar_length' => 4,
    'repetitions' => 1,
    'exercise_count' => 10,
]);

// Simulate the logic in EarTrainingLevelController
if ($request->has('function_patterns') && is_string($request->input('function_patterns'))) {
    $fp = trim($request->input('function_patterns'));
    $parsed = [];
    if ($fp !== '') {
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
    $request->merge(['function_patterns' => empty($parsed) ? null : $parsed]);
}

$validated = $request->validate([
    'level_number' => 'required|integer|min:1',
    'exercise_type' => 'required|in:identify_function,identify_progression',
    'function_patterns' => 'nullable|array',
    'tempo_bpm' => 'required|integer|min:30|max:300',
    'midi_program' => 'required|integer|min:0|max:127',
    'chord_voicing' => 'required|in:block,arpeggiated',
    'chord_size' => 'required|in:3,4,5',
    'chord_purity' => 'required|in:pure,mixed,any',
    'answer_display' => 'required|in:leadership_only,with_influences',
    'chord_regularity' => 'required|in:regular,irregular,any',
    'bar_length' => 'required|integer|min:1|max:16',
    'repetitions' => 'required|integer|min:1|max:10',
    'exercise_count' => 'required|integer|min:1|max:100',
]);

$level->update($validated);

$level->refresh();
echo "After update: " . json_encode($level->function_patterns) . "\n";
