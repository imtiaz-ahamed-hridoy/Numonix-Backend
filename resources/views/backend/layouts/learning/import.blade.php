@extends('backend.app')
@section('title', 'Import Lesson')

@section('content')
<div class="row">
  <div class="col-12">

    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h4 class="card-title mb-1">Import a Lesson from a Zip</h4>
          <p class="text-muted mb-0">Upload one zip per lesson. Nothing is saved until you have seen the preview and pressed Confirm.</p>
        </div>
        <a href="{{ route('learning.index') }}" class="btn btn-outline-secondary">← Back to Learning CMS</a>
      </div>

      <div class="card-body">
        <div class="alert alert-info">
          <strong>What happens:</strong> the zip is unpacked into a private folder, checked from top to bottom, and shown
          to you page by page. Only when you press <strong>Confirm</strong> is anything written. An imported lesson always
          starts <strong>unpublished</strong>, so nothing appears in the app, and no notification is sent to users, until
          you publish it yourself.
        </div>

        <form action="{{ route('learning.import.check') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="mb-3">
            <label class="form-label fw-semibold">Lesson zip <span class="text-danger">*</span></label>
            <input type="file" name="lesson_zip" accept=".zip,application/zip" class="form-control" required>
            <div class="form-text">
              ZIP upload limit: {{ $maxUploadMb }} MB. Inside the zip: up to {{ $maxZipFiles }} files,
              {{ $maxZipFileMb }} MB per file, and {{ $maxZipTotalMb }} MB of combined extracted data.
              Include one lesson file (<code>lesson.txt</code> or <code>lesson.md</code>) plus the supported
              pictures and sound files it names.
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Check this zip →</button>
        </form>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header">
        <h5 class="card-title mb-0">What the zip should look like</h5>
      </div>
      <div class="card-body">
        <pre class="bg-light border rounded p-3 mb-0" style="font-size:13px">my-lesson.zip
├── lesson.txt
└── images/
    ├── cover.png
    └── diagram-1.png</pre>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">The lesson file format</h5>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#formatHelp">
          Show / hide
        </button>
      </div>
      <div class="collapse show" id="formatHelp">
        <div class="card-body">

          <h6 class="fw-semibold">1. Settings at the top, one per line</h6>
          <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered mb-0">
              <thead class="table-light">
                <tr><th style="width:140px">Setting</th><th>Meaning</th></tr>
              </thead>
              <tbody>
                <tr><td><code>title</code></td><td><strong>Required.</strong> The lesson name.</td></tr>
                <tr><td><code>category</code></td><td><strong>Required.</strong> One of <code>lesson</code>, <code>core_theory</code>, <code>advanced_insight</code>, <code>case_study</code>, <code>fnh_architecture</code>. This decides which blocks are allowed.</td></tr>
                <tr><td><code>subtitle</code></td><td>Optional second line.</td></tr>
                <tr><td><code>group</code></td><td>The shelf this lesson sits on, by name. Required for <code>case_study</code> and <code>fnh_architecture</code>.</td></tr>
                <tr><td><code>read_time</code></td><td>Free text, e.g. <code>8 min</code>.</td></tr>
                <tr><td><code>summary</code></td><td>The paragraph shown on the lesson card.</td></tr>
                <tr><td><code>status</code></td><td><code>active</code>, <code>coming_soon</code> or <code>inactive</code>. Defaults to <code>active</code>.</td></tr>
                <tr><td><code>premium</code></td><td><code>yes</code> or <code>no</code>. Leave it out to use the category rule.</td></tr>
                <tr><td><code>thumbnail</code></td><td>A picture in the zip to use as the cover.</td></tr>
                <tr><td><code>slug</code></td><td>Optional web address. Built from the title if you leave it out.</td></tr>
              </tbody>
            </table>
          </div>

          <h6 class="fw-semibold">2. Then a blank line, then the pages</h6>
          <p class="text-muted">Each screen starts with <code>== PAGE: Page title</code>, optionally followed by
          <code>section: A small label</code>.</p>

          <h6 class="fw-semibold">3. Block markers</h6>
          <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered mb-0">
              <thead class="table-light">
                <tr><th style="width:260px">You write</th><th>You get</th></tr>
              </thead>
              <tbody>
                <tr><td><code># Some text</code></td><td>Big heading (<code>title</code>)</td></tr>
                <tr><td><code>## Some text</code></td><td>Smaller heading (<code>subtitle</code>)</td></tr>
                <tr><td><code>LABEL: Some text</code></td><td>Section tag (<code>section_label</code>)</td></tr>
                <tr><td>any ordinary line</td><td>Paragraph (<code>text</code>) — lines next to each other join into one paragraph</td></tr>
                <tr><td><code>- item</code></td><td>Bullet list — lines next to each other group together</td></tr>
                <tr><td><code>[ ] item</code></td><td>Tickable checklist — lines next to each other group together</td></tr>
                <tr><td><code>INFO: Title | Body</code></td><td>Soft callout box (<code>info_box</code>)</td></tr>
                <tr><td><code>KEY: Title | Body</code></td><td>Key insight box (<code>key_insight</code>)</td></tr>
                <tr><td><code>IMAGE: file | caption | alt</code></td><td>Picture (<code>image</code>)</td></tr>
                <tr><td><code>CLEAR: file | caption | alt</code></td><td>Picture with no background (<code>transparent_image</code>)</td></tr>
                <tr><td><code>AUDIO: file | caption</code></td><td>Sound clip (<code>audio</code>)</td></tr>
                <tr><td><code>TABLE:</code><br>then rows of <code>a | b | c</code></td><td>Table</td></tr>
                <tr><td><code>JSON type:</code><br>…JSON…<br><code>END</code></td><td>Any block type, from JSON you copied out of a lesson that already works. This is how you do <code>sentence_visual</code> and the FNH / Case Study blocks.</td></tr>
              </tbody>
            </table>
          </div>

          <h6 class="fw-semibold">4. A complete short example</h6>
          <pre class="bg-light border rounded p-3 mb-0" style="font-size:13px">title: Introduction to Functions
subtitle: Understanding T, S and D
category: lesson
read_time: 8 min
summary: A gentle first look at how harmony moves.
status: active
premium: no
thumbnail: images/cover.png

== PAGE: The Three Families
section: Core Pattern

# The Three Families
## Why function beats chord names
LABEL: Start here
Every chord in a key does one of three jobs. Learning the job is
more useful than learning the name.

- Tonic feels like home
- Subdominant feels like leaving
- Dominant feels like pulling back

IMAGE: images/diagram-1.png | The three families | Diagram of T, S and D

INFO: Remember | You are listening for the job, not the label.
KEY: Key insight | Function is motion; names are just labels.

[ ] I can describe what Tonic feels like
[ ] I can describe what Dominant feels like

TABLE: The primary cycle
Beat | 1 | 2 | 3 | 4
Function | T | S | D | T</pre>

          <div class="alert alert-secondary mt-3 mb-0">
            <strong>Allowed file types inside the zip:</strong>
            @foreach($allowedExtensions as $label => $extensions)
              <br><span class="fw-semibold">{{ $label }}:</span> {{ implode(', ', $extensions) }}
            @endforeach
          </div>

        </div>
      </div>
    </div>

  </div>
</div>
@endsection
