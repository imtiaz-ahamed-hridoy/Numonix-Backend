<?php

namespace App\Http\Controllers\Web\Backend\EarTraining;

use App\Http\Controllers\Controller;
use App\Models\EarTrainingExplanationTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EarTrainingExplanationTemplateController extends Controller
{
    public function index()
    {
        $templates = EarTrainingExplanationTemplate::orderBy('type')->get();
        return view('backend.layouts.ear-training.templates.index', compact('templates'));
    }

    public function create()
    {
        return view('backend.layouts.ear-training.templates.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateTemplate($request);

        EarTrainingExplanationTemplate::create($data);

        return redirect()->route('admin.ear-training.templates.index')->with('t-success', 'Template created successfully.');
    }

    public function edit(EarTrainingExplanationTemplate $template)
    {
        return view('backend.layouts.ear-training.templates.edit', compact('template'));
    }

    public function update(Request $request, EarTrainingExplanationTemplate $template)
    {
        $data = $this->validateTemplate($request, $template);

        $template->update($data);

        return redirect()->route('admin.ear-training.templates.index')->with('t-success', 'Template updated successfully.');
    }

    public function destroy(EarTrainingExplanationTemplate $template)
    {
        $template->delete();
        return redirect()->route('admin.ear-training.templates.index')->with('t-success', 'Template deleted successfully.');
    }

    private function validateTemplate(Request $request, ?EarTrainingExplanationTemplate $template = null): array
    {
        $isFunction = $request->input('type') === 'function';

        // Function templates name one answer button (title) and explain it
        // (body) for Which Function questions: one row per function token.
        $functionRules = $isFunction ? [
            'from_function' => [
                'required',
                'string',
                Rule::in(EarTrainingLevelController::FNH_TOKENS),
                // Compared exactly in PHP: the database collation is case
                // insensitive, so it would treat D# and d# as the same token.
                function (string $attribute, mixed $value, \Closure $fail) use ($template) {
                    $taken = EarTrainingExplanationTemplate::where('type', 'function')
                        ->when($template, fn ($q) => $q->where('id', '!=', $template->id))
                        ->pluck('from_function')
                        ->all();
                    if (in_array($value, $taken, true)) {
                        $fail('A Function template for this token already exists. Edit that one instead.');
                    }
                },
            ],
            'title' => ['required', 'string'],
            'body' => ['required', 'string'],
        ] : [];

        return $request->validate(array_merge([
            'type' => 'required|in:transition,pattern,contrast,hint,prompt,function',
            'from_function' => 'nullable|string',
            'to_function' => 'nullable|string',
            'phrase' => 'nullable|string',
            'pattern' => 'nullable|string',
            'title' => 'nullable|string',
            'body' => 'nullable|string',
            'hint_text' => 'nullable|string',
            'display_value' => 'nullable|string',
            'exercise_type' => 'nullable|string',
            'prompt_text' => 'nullable|string',
        ], $functionRules), [
            'from_function.in' => 'Invalid function token. Tokens are case-sensitive: ' . implode(', ', EarTrainingLevelController::FNH_TOKENS) . '.',
            'from_function.required' => 'Function templates need a From Function token.',
            'title.required' => 'Function templates need a Title (the button name).',
            'body.required' => 'Function templates need a Body (the explanation).',
        ]);
    }
}
