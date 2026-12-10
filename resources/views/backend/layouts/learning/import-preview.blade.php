@extends('backend.app')
@section('title', 'Import Lesson · Preview')

@php
    $lesson   = $plan->lesson;
    $errors_  = $plan->errors();
    $warnings = $plan->warnings();
    $category = $lesson->category();
    $imageExtensions = \App\Services\LearningImport\ZipExtractor::IMAGE_EXTENSIONS;
@endphp

@section('content')
<div class="row">
  <div class="col-12">

    {{-- -- What would happen ------------------------------------------------ --}}
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h4 class="card-title mb-1">Import preview — nothing has been saved yet</h4>
          <p class="text-muted mb-0">Read this through, then press Confirm at the bottom.</p>
        </div>
        <a href="{{ route('learning.import.form') }}" class="btn btn-outline-secondary">← Upload a different zip</a>
      </div>
      <div class="card-body">
        <div class="alert {{ $plan->isReplace() ? 'alert-warning' : 'alert-primary' }} mb-3">
          <strong>{{ $plan->isReplace() ? 'REPLACE' : 'CREATE' }}:</strong> {{ $plan->headline() }}
        </div>

        <div class="row text-center">
          <div class="col-md-3 mb-2">
            <div class="border rounded p-3 h-100">
              <div class="fs-3 fw-bold {{ $errors_ === [] ? 'text-success' : 'text-danger' }}">{{ count($errors_) }}</div>
              <div class="text-muted">{{ $errors_ === [] ? 'problems — all clear' : 'problems (must fix)' }}</div>
            </div>
          </div>
          <div class="col-md-3 mb-2">
            <div class="border rounded p-3 h-100">
              <div class="fs-3 fw-bold {{ $warnings === [] ? 'text-success' : 'text-warning' }}">{{ count($warnings) }}</div>
              <div class="text-muted">things to check</div>
            </div>
          </div>
          <div class="col-md-3 mb-2">
            <div class="border rounded p-3 h-100">
              <div class="fs-3 fw-bold">{{ count($lesson->pages) }}</div>
              <div class="text-muted">pages</div>
            </div>
          </div>
          <div class="col-md-3 mb-2">
            <div class="border rounded p-3 h-100">
              <div class="fs-3 fw-bold">{{ $plan->savableElementCount() }}</div>
              <div class="text-muted">blocks to save</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- -- Problems and warnings -------------------------------------------- --}}
    @if($errors_ !== [] || $warnings !== [])
    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title mb-0">What the check found</h5>
      </div>
      <div class="card-body">
        @foreach($errors_ as $issue)
          <div class="alert alert-danger d-flex mb-2">
            <span class="me-2">⛔</span>
            <div>
              @if($issue->where || $issue->line)
                <div class="fw-semibold">
                  {{ $issue->where }}@if($issue->line) @if($issue->where) · @endif line {{ $issue->line }} @endif
                </div>
              @endif
              {{ $issue->message }}
            </div>
          </div>
        @endforeach

        @foreach($warnings as $issue)
          <div class="alert alert-warning d-flex mb-2">
            <span class="me-2">⚠️</span>
            <div>
              @if($issue->where || $issue->line)
                <div class="fw-semibold">
                  {{ $issue->where }}@if($issue->line) @if($issue->where) · @endif line {{ $issue->line }} @endif
                </div>
              @endif
              {{ $issue->message }}
            </div>
          </div>
        @endforeach
      </div>
    </div>
    @else
    <div class="alert alert-success">✅ Everything checks out. No problems and nothing to query.</div>
    @endif

    {{-- -- The form carrying the decisions --------------------------------- --}}
    <form method="POST" action="{{ route('learning.import.review') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $plan->token }}">

      {{-- -- Lesson settings as they will be saved ------------------------- --}}
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Lesson settings</h5></div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
              <tbody>
                <tr><th style="width:200px">Title</th><td>{{ $lesson->title() ?? '—' }}</td></tr>
                <tr><th>Subtitle</th><td>{{ $lesson->meta('subtitle') ?? '—' }}</td></tr>
                <tr><th>Category</th><td><code>{{ $category ?? '—' }}</code></td></tr>
                <tr>
                  <th>Web address (slug)</th>
                  <td>
                    <code>{{ $plan->slug ?? '—' }}</code>
                    @if($plan->isReplace())
                      <span class="badge bg-secondary ms-1">kept from the existing lesson</span>
                    @endif
                  </td>
                </tr>
                <tr><th>Read time</th><td>{{ $lesson->meta('read_time') ?? '—' }}</td></tr>
                <tr><th>Summary</th><td>{{ $lesson->meta('summary') ?? '—' }}</td></tr>
                <tr>
                  <th>Status</th>
                  <td>{{ $lesson->status() }}@if($plan->isReplace()) <span class="badge bg-secondary ms-1">kept from the existing lesson</span>@endif</td>
                </tr>
                <tr>
                  <th>Premium</th>
                  <td>
                    @if($plan->isReplace())
                      <span class="badge bg-secondary">kept from the existing lesson</span>
                    @elseif($lesson->premium() === null)
                      Use the category rule
                    @else
                      {{ $lesson->premium() ? 'Yes — locked' : 'No — free' }}
                    @endif
                  </td>
                </tr>
                <tr>
                  <th>Published</th>
                  <td>
                    @if($plan->isReplace())
                      <span class="badge bg-secondary">kept from the existing lesson</span>
                    @else
                      <span class="badge bg-warning text-dark">No — imports always start unpublished</span>
                    @endif
                  </td>
                </tr>
                <tr>
                  <th>Cover image</th>
                  <td>
                    @if($lesson->thumbnail())
                      <code>{{ $lesson->thumbnail() }}</code>
                      @if(in_array(strtolower(pathinfo($lesson->thumbnail(), PATHINFO_EXTENSION)), $imageExtensions, true) && in_array($lesson->thumbnail(), $plan->files, true))
                        <div class="mt-2">
                          <img src="{{ route('learning.import.file', ['token' => $plan->token, 'path' => $lesson->thumbnail()]) }}"
                               alt="Cover image" class="border rounded" style="max-height:120px">
                        </div>
                      @endif
                    @else
                      — none
                    @endif
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {{-- -- Create or replace --------------------------------------------- --}}
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Create a new lesson, or replace an existing one?</h5></div>
        <div class="card-body">

          <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="mode" id="modeCreate" value="create"
                   {{ $plan->isReplace() ? '' : 'checked' }}>
            <label class="form-check-label" for="modeCreate">
              <strong>Create a new lesson</strong> — the safe default. Existing content is never touched.
            </label>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="radio" name="mode" id="modeReplace" value="replace"
                   {{ $plan->isReplace() ? 'checked' : '' }}>
            <label class="form-check-label" for="modeReplace">
              <strong>Replace an existing lesson's content</strong> — rebuilds its pages and blocks. The lesson row itself,
              its web address, its group, its published state, people's completion progress and any attached quiz are all kept.
            </label>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Lesson to replace</label>
            <select name="target_learning_id" class="form-select">
              <option value="">— choose a lesson —</option>
              @foreach($replaceCandidates as $candidate)
                <option value="{{ $candidate->id }}"
                  {{ $plan->target && $plan->target->id === $candidate->id ? 'selected' : '' }}>
                  #{{ $candidate->id }} — {{ $candidate->title }} ({{ $candidate->slug }}){{ $candidate->is_published ? ' · published' : '' }}
                </option>
              @endforeach
            </select>
            <div class="form-text">
              Only lessons in the <code>{{ $category ?? 'same' }}</code> category are listed, because the two kinds allow
              different blocks. Changing this needs a re-check before you can confirm.
            </div>
          </div>

          @if($plan->isReplace())
            <div class="alert alert-warning mb-0">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="confirm_replace" id="confirmReplace" value="1">
                <label class="form-check-label" for="confirmReplace">
                  I understand this rebuilds the pages and blocks of
                  <strong>#{{ $plan->target->id }} "{{ $plan->target->title }}"</strong>.
                </label>
              </div>
            </div>
          @endif

        </div>
      </div>

      {{-- -- Group --------------------------------------------------------- --}}
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Group (the shelf this lesson sits on)</h5></div>
        <div class="card-body">
          @if($plan->isReplace())
            <p class="mb-0">
              A replace never moves a lesson between groups. This lesson will stay on
              <strong>{{ $plan->group?->label ?? 'no group' }}</strong>.
            </p>
          @else
            <div class="mb-3">
              <label class="form-label fw-semibold">Use this group</label>
              <select name="group_choice" class="form-select">
                <option value="none" {{ $plan->groupAction === 'none' ? 'selected' : '' }}>— no group —</option>
                @if($lesson->groupLabel())
                  <option value="create" {{ $plan->groupAction === 'create' ? 'selected' : '' }}>
                    Create a new group called "{{ $lesson->groupLabel() }}"
                  </option>
                @endif
                @foreach($suggestedGroups as $group)
                  <option value="{{ $group->id }}"
                    {{ $plan->groupAction === 'existing' && $plan->group && $plan->group->id === $group->id ? 'selected' : '' }}>
                    #{{ $group->id }} — {{ $group->label }}
                  </option>
                @endforeach
              </select>
              <div class="form-text">
                The lesson file says <code>group: {{ $lesson->groupLabel() ?? '(not set)' }}</code>.
                Groups are never created automatically — if you want a new one, choose it above.
                Changing this needs a re-check before you can confirm.
              </div>
            </div>
          @endif
        </div>
      </div>

      {{-- -- Page by page -------------------------------------------------- --}}
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Page by page</h5></div>
        <div class="card-body">
          @forelse($lesson->pages as $pageIndex => $page)
            <div class="border rounded mb-3">
              <div class="bg-light border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                <div>
                  <span class="badge bg-dark me-2">Page {{ $pageIndex + 1 }}</span>
                  <strong>{{ $page->title ?? '(no page title)' }}</strong>
                  @if($page->sectionTitle)
                    <span class="text-muted">· {{ $page->sectionTitle }}</span>
                  @endif
                </div>
                <span class="text-muted" style="font-size:12px">{{ count($page->elements) }} block(s)</span>
              </div>

              <div class="px-3 py-2">
                @forelse($page->elements as $elementIndex => $element)
                  @php $skipped = $plan->isSkipped($pageIndex, $elementIndex); @endphp
                  <div class="d-flex align-items-start py-2 {{ $loop->last ? '' : 'border-bottom' }} {{ $skipped ? 'opacity-50' : '' }}">
                    <div class="me-2 text-muted" style="min-width:28px">{{ $elementIndex + 1 }}.</div>
                    <div class="me-3" style="min-width:190px">
                      <span class="badge {{ $skipped ? 'bg-danger' : 'bg-secondary' }}">{{ $element->type }}</span>
                      @if($skipped)
                        <div class="text-danger" style="font-size:12px">will NOT be saved</div>
                      @endif
                    </div>
                    <div class="flex-grow-1">
                      @if($element->isFileType() && in_array(strtolower(pathinfo((string) $element->file, PATHINFO_EXTENSION)), $imageExtensions, true) && in_array($element->file, $plan->files, true))
                        <div class="mb-1">
                          <img src="{{ route('learning.import.file', ['token' => $plan->token, 'path' => $element->file]) }}"
                               alt="{{ $element->data['alt'] ?? $element->file }}"
                               class="border rounded" style="max-height:140px">
                        </div>
                      @endif
                      <div style="font-size:13px">
                        @if($element->isFileType())
                          <code>{{ $element->file }}</code>
                          @if(! in_array($element->file, $plan->files, true))
                            <span class="badge bg-danger ms-1">missing from the zip</span>
                          @endif
                          @if($element->caption)
                            <div class="text-muted">Caption: {{ $element->caption }}</div>
                          @endif
                        @else
                          {{ \Illuminate\Support\Str::limit($element->summary(), 400) }}
                        @endif
                      </div>
                    </div>
                  </div>
                @empty
                  <div class="text-muted py-2">This page has no blocks.</div>
                @endforelse
              </div>
            </div>
          @empty
            <div class="alert alert-danger mb-0">This lesson file has no pages.</div>
          @endforelse
        </div>
      </div>

      {{-- -- Files in the zip ---------------------------------------------- --}}
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Files in the zip</h5></div>
        <div class="card-body">
          <ul class="mb-0" style="font-size:13px">
            @foreach($plan->files as $file)
              <li>
                <code>{{ $file }}</code>
                @if($file === $plan->lessonFile)
                  <span class="badge bg-info ms-1">the lesson file</span>
                @elseif(in_array($file, $plan->unusedFiles, true))
                  <span class="badge bg-warning text-dark ms-1">not used by any block</span>
                @else
                  <span class="badge bg-success ms-1">used</span>
                @endif
              </li>
            @endforeach
          </ul>
        </div>
      </div>

      {{-- -- Actions ------------------------------------------------------- --}}
      <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-2 align-items-center">
          <button type="submit" formaction="{{ route('learning.import.review') }}" class="btn btn-outline-primary">
            ↻ Re-check with these choices
          </button>

          <button type="submit" formaction="{{ route('learning.import.commit') }}"
                  class="btn btn-success"
                  {{ $plan->canCommit() ? '' : 'disabled' }}>
            ✓ Confirm and {{ $plan->isReplace() ? 'replace the content of this lesson' : 'create this lesson' }}
          </button>

          @unless($plan->canCommit())
            <span class="text-danger">Fix the {{ count($errors_) }} problem(s) above first, then upload the zip again.</span>
          @endunless

          <span class="text-muted ms-auto" style="font-size:12px">Import reference: {{ $plan->token }}</span>
        </div>
      </div>
    </form>

    <form method="POST" action="{{ route('learning.import.cancel') }}" class="mb-5">
      @csrf
      <input type="hidden" name="token" value="{{ $plan->token }}">
      <button type="submit" class="btn btn-outline-danger">✕ Cancel and delete the uploaded files</button>
    </form>

  </div>
</div>
@endsection
