@extends('backend.app')

@section('title', 'Edit Question')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Question in: {{ $quiz->title }}</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('quiz.questions.index', $quiz->id) }}">Questions</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('quiz.questions.update', [$quiz->id, $question->id]) }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="question_text">Question Text</label>
                                    <textarea name="question_text" id="question_text" class="form-control @error('question_text') is-invalid @enderror"
                                        rows="2">{{ old('question_text', $question->question_text) }}</textarea>
                                    @error('question_text')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="type">Question Type</label>
                                    <select name="type" id="type_selector" class="form-control">
                                        <option value="mcq" {{ $question->type === 'mcq' ? 'selected' : '' }}>MCQ
                                        </option>
                                        <option value="drag_drop" {{ $question->type === 'drag_drop' ? 'selected' : '' }}>
                                            Drag & Drop</option>
                                        <option value="tap_order" {{ $question->type === 'tap_order' ? 'selected' : '' }}>
                                            Tap Order</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="image">Question Image (Optional)</label>
                                    <input type="file" name="image" id="image" class="form-control"
                                        accept="image/*">
                                    @if ($question->image_url)
                                        <img src="{{ $question->image_url }}" alt="Img" class="mt-2"
                                            style="max-height: 100px;">
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="sort_order">Sort Order</label>
                                    <input type="number" name="sort_order" id="sort_order" class="form-control"
                                        value="{{ $question->sort_order }}">
                                </div>
                            </div>
                        </div>

                        <hr>

                        {{-- MCQ Section --}}
                        <div id="mcq_section" class="type_section" {!! $question->type !== 'mcq' ? 'style="display:none;"' : '' !!}>
                            <h4>MCQ Options</h4>
                            <div id="mcq_options_container">
                                @if ($question->type === 'mcq' && is_array($question->options))
                                    @foreach ($question->options as $index => $option)
                                        <div class="input-group mb-2">
                                            <div class="input-group-text">
                                                <input type="radio" name="mcq_correct" value="{{ $index }}"
                                                    {{ (string) $question->correct_answer === (string) $index ? 'checked' : '' }}>
                                            </div>
                                            <input type="text" name="mcq_options[]" class="form-control"
                                                value="{{ $option }}" required>
                                            <button type="button" class="btn btn-danger remove_row"><i
                                                    class="fe fe-trash"></i></button>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="input-group mb-2">
                                        <div class="input-group-text">
                                            <input type="radio" name="mcq_correct" value="0" checked>
                                        </div>
                                        <input type="text" name="mcq_options[]" class="form-control"
                                            placeholder="Option 1" required>
                                    </div>
                                @endif
                            </div>
                            <button type="button" class="btn btn-sm btn-info" id="add_mcq_option">Add Option</button>
                        </div>

                        {{-- Drag Drop Section --}}
                        <div id="drag_drop_section" class="type_section" {!! $question->type !== 'drag_drop' ? 'style="display:none;"' : '' !!}>
                            <div class="alert alert-info py-2">
                                <i class="fe fe-info me-2"></i> <strong>Simple Guide:</strong> Manage your
                                <strong>Tokens</strong> and <strong>Slots</strong> below. Assign each token to its correct
                                slot using the dropdown.
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <h5 class="mb-3 text-primary">1. Draggable Tokens</h5>
                                    <div id="drag_tokens_container">
                                        @if ($question->type === 'drag_drop' && isset($question->options['tokens']))
                                            @foreach ($question->options['tokens'] as $tIndex => $token)
                                                <div class="card bg-light mb-2 border token-item">
                                                    <div class="card-body p-3">
                                                        <div class="row align-items-center">
                                                            <div class="col-7">
                                                                <input type="text" name="drag_tokens[]"
                                                                    class="form-control" value="{{ $token }}"
                                                                    required>
                                                            </div>
                                                            <div class="col-4">
                                                                <select name="token_slot_mapping[{{ $tIndex }}]"
                                                                    class="form-control token-mapping-select"
                                                                    data-selected="{{ $question->correct_answer[$tIndex] ?? '' }}">
                                                                    {{-- Populated by JS --}}
                                                                </select>
                                                            </div>
                                                            <div class="col-1 text-end">
                                                                <button type="button"
                                                                    class="btn btn-sm btn-danger remove_token"><i
                                                                        class="fe fe-trash"></i></button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="add_drag_token">
                                        <i class="fe fe-plus"></i> Add Token
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="mb-3 text-success">2. Drop Slots</h5>
                                    <div id="drag_slots_container">
                                        @if ($question->type === 'drag_drop' && isset($question->options['slots']))
                                            @foreach ($question->options['slots'] as $sIndex => $slot)
                                                <div class="input-group mb-2 slot-item">
                                                    <span class="input-group-text">Slot {{ $sIndex + 1 }}</span>
                                                    <input type="text" name="drag_slots[]"
                                                        class="form-control slot-input" value="{{ $slot }}"
                                                        required>
                                                    @if ($sIndex > 0)
                                                        <button type="button" class="btn btn-danger remove_slot"><i
                                                                class="fe fe-trash"></i></button>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="input-group mb-2 slot-item">
                                                <span class="input-group-text">Slot 1</span>
                                                <input type="text" name="drag_slots[]" class="form-control slot-input"
                                                    placeholder="Slot Name" required>
                                            </div>
                                        @endif
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-success" id="add_drag_slot">
                                        <i class="fe fe-plus"></i> Add Slot
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Tap Order Section --}}
                        <div id="tap_order_section" class="type_section" {!! $question->type !== 'tap_order' ? 'style="display:none;"' : '' !!}>
                            <div class="alert alert-info py-2">
                                <i class="fe fe-info me-2"></i> <strong>Simple Guide:</strong> Set the correct sequence
                                numbers (1, 2, 3...) for each item.
                            </div>

                            <h5 class="mb-3 text-primary mt-4">Items and Their Order</h5>
                            <div id="tap_items_container">
                                @if ($question->type === 'tap_order' && is_array($question->options))
                                    @php
                                        // correct_answer is [index1, index2, index3] in order.
                                        // We need to map it back to 1, 2, 3... for each item.
                                        $orderMapping = [];
                                        if (is_array($question->correct_answer)) {
                                            foreach ($question->correct_answer as $seq => $itemIdx) {
                                                $orderMapping[$itemIdx] = $seq + 1;
                                            }
                                        }
                                    @endphp
                                    @foreach ($question->options as $idx => $item)
                                        <div class="row align-items-center mb-2 tap-item">
                                            <div class="col-8">
                                                <input type="text" name="tap_items[]" class="form-control"
                                                    value="{{ $item }}" required>
                                            </div>
                                            <div class="col-3">
                                                <input type="number" name="tap_order[]" class="form-control"
                                                    value="{{ $orderMapping[$idx] ?? '' }}" min="1" required>
                                            </div>
                                            <div class="col-1 text-end">
                                                <button type="button" class="btn btn-danger btn-sm remove_tap_row"><i
                                                        class="fe fe-trash"></i></button>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="add_tap_item">
                                <i class="fe fe-plus"></i> Add Item
                            </button>
                        </div>

                        <hr>

                        <div class="form-group mt-3">
                            <button type="submit" class="btn btn-primary btn-lg px-5">Update Question</button>
                            <a href="{{ route('quiz.questions.index', $quiz->id) }}"
                                class="btn btn-secondary btn-lg">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Section Switcher
            $('#type_selector').on('change', function() {
                $('.type_section').hide();
                $('.type_section').find('input, textarea, select').prop('disabled', true);

                let selectedSection = $('#' + $(this).val() + '_section');
                selectedSection.show();
                selectedSection.find('input, textarea, select').prop('disabled', false);
            });
            $('#type_selector').trigger('change');

            // --- MCQ Logic ---
            $('#add_mcq_option').click(function() {
                let index = $('#mcq_options_container .input-group').length;
                $('#mcq_options_container').append(`
                    <div class="input-group mb-2">
                        <div class="input-group-text">
                            <input type="radio" name="mcq_correct" value="${index}">
                        </div>
                        <input type="text" name="mcq_options[]" class="form-control" placeholder="Option ${index + 1}" required>
                        <button type="button" class="btn btn-danger remove_row"><i class="fe fe-trash"></i></button>
                    </div>
                `);
            });

            // --- Drag & Drop Logic ---
            function updateSlotDropdowns() {
                let slots = [];
                $('.slot-input').each(function(index) {
                    let val = $(this).val() || `Slot ${index + 1}`;
                    slots.push({
                        id: index,
                        name: val
                    });
                });

                $('.token-mapping-select').each(function() {
                    let currentVal = $(this).val() || $(this).data('selected');
                    $(this).empty();
                    slots.forEach(slot => {
                        let selected = (currentVal == slot.id) ? 'selected' : '';
                        $(this).append(
                            `<option value="${slot.id}" ${selected}>Drop into: ${slot.name}</option>`
                            );
                    });
                });
            }

            $(document).on('input', '.slot-input', updateSlotDropdowns);

            $('#add_drag_token').click(function() {
                let index = $('#drag_tokens_container .token-item').length;
                let html = `
                    <div class="card bg-light mb-2 border token-item">
                        <div class="card-body p-3">
                            <div class="row align-items-center">
                                <div class="col-7">
                                    <input type="text" name="drag_tokens[]" class="form-control" placeholder="Item to drag" required>
                                </div>
                                <div class="col-4">
                                    <select name="token_slot_mapping[${index}]" class="form-control token-mapping-select">
                                    </select>
                                </div>
                                <div class="col-1">
                                    <button type="button" class="btn btn-sm btn-danger remove_token"><i class="fe fe-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                $('#drag_tokens_container').append(html);
                updateSlotDropdowns();
            });

            $('#add_drag_slot').click(function() {
                let index = $('#drag_slots_container .slot-item').length;
                $('#drag_slots_container').append(`
                    <div class="input-group mb-2 slot-item">
                        <span class="input-group-text">Slot ${index + 1}</span>
                        <input type="text" name="drag_slots[]" class="form-control slot-input" placeholder="Drop Box Name" required>
                        <button type="button" class="btn btn-danger remove_slot"><i class="fe fe-trash"></i></button>
                    </div>
                `);
                updateSlotDropdowns();
            });

            // --- Tap Order Logic ---
            $('#add_tap_item').click(function() {
                $('#tap_items_container').append(`
                    <div class="row align-items-center mb-2 tap-item">
                        <div class="col-8">
                            <input type="text" name="tap_items[]" class="form-control" placeholder="Item" required>
                        </div>
                        <div class="col-3">
                            <input type="number" name="tap_order[]" class="form-control" placeholder="Order" min="1" required>
                        </div>
                        <div class="col-1">
                            <button type="button" class="btn btn-danger btn-sm remove_tap_row"><i class="fe fe-trash"></i></button>
                        </div>
                    </div>
                `);
            });

            // Global Removal Helpers
            $(document).on('click', '.remove_row', function() {
                $(this).closest('.input-group').remove();
            });
            $(document).on('click', '.remove_token', function() {
                $(this).closest('.token-item').remove();
                updateTokenIndices();
            });
            $(document).on('click', '.remove_slot', function() {
                $(this).closest('.slot-item').remove();
                updateSlotDropdowns();
            });
            $(document).on('click', '.remove_tap_row', function() {
                $(this).closest('.tap-item').remove();
            });

            function updateTokenIndices() {
                $('#drag_tokens_container .token-item').each(function(index) {
                    $(this).find('.token-mapping-select').attr('name', `token_slot_mapping[${index}]`);
                });
            }

            // Init
            updateSlotDropdowns();
        });
    </script>
@endpush
