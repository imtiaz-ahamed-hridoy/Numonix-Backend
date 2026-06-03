@extends('backend.app')

@section('title', 'Edit CMS Page')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Page - {{ $page->title }}</h1>
        </div>
        <div class="ms-auto pageheader-btn">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('cms.pages.index') }}">CMS Pages</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card box-shadow-0">
                <div class="card-body">
                    <form method="POST" action="{{ route('cms.pages.update', $page->id) }}">
                        @csrf
                        <div class="form-group">
                            <label>Title</label>
                            <input name="title" value="{{ old('title', $page->title) }}" class="form-control" placeholder="Page title" required />
                            @error('title') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Slug</label>
                            <input name="slug" value="{{ old('slug', $page->slug) }}" class="form-control" placeholder="URL slug" required />
                            @error('slug') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group">
                            <label>Subtitle</label>
                            <input name="subtitle" value="{{ old('subtitle', $page->subtitle) }}" class="form-control" placeholder="Short subtitle" />
                            @error('subtitle') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-group form-check">
                            <input type="checkbox" name="published" class="form-check-input" {{ old('published', $page->published) ? 'checked' : '' }} /> <label class="form-check-label">Published</label>
                        </div>
                        <div class="form-group">
                            <button class="btn btn-primary">Save</button>
                            <a href="{{ route('cms.pages.index') }}" class="btn btn-danger ms-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <h3>Sections</h3>
                    <ul>
                        @foreach($page->sections as $s)
                            <li class="mb-2">
                                <strong>{{ $s->type }}</strong> (order: {{ $s->order }})
                                <form method="POST" action="{{ route('cms.sections.update', $s->id) }}" class="d-inline-block ms-2">
                                    @csrf
                                    <input type="hidden" name="order" value="{{ $s->order }}" />
                                    <button class="btn btn-sm btn-secondary">Update Order</button>
                                </form>
                                <form method="POST" action="{{ route('cms.sections.destroy', $s->id) }}" class="d-inline-block ms-1" data-delete-form>
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>

                    <hr />
                    <h4>Add Section</h4>
                    <form id="add-section-form" method="POST" action="{{ route('cms.pages.sections.store', $page->id) }}">
                        @csrf
                        <div class="form-group">
                            <label>Type</label>
                            <select id="section-type" name="type" class="form-control">
                                <option value="intro">Intro</option>
                                <option value="glossary_list">Glossary List</option>
                                <option value="steps">Steps</option>
                                <option value="complete_glossary">Complete Glossary</option>
                            </select>
                        </div>

                        <div id="type-intro" class="type-block">
                            <div class="form-group">
                                <label>Paragraphs (one per line)</label>
                                <textarea id="intro-paragraphs" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="form-group">
                                <label>Bullets (one per line)</label>
                                <textarea id="intro-bullets" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <div id="type-glossary_list" class="type-block" style="display:none">
                            <div id="glossary-rows">
                                <div class="glossary-row mb-2">
                                    <input class="form-control mb-1 glossary-term" placeholder="Term" />
                                    <input class="form-control glossary-def" placeholder="Definition" />
                                </div>
                            </div>
                            <button type="button" id="add-glossary" class="btn btn-sm btn-outline-secondary mt-2">Add Item</button>
                        </div>

                        <div id="type-steps" class="type-block" style="display:none">
                            <div id="steps-rows">
                                <div class="step-row mb-2">
                                    <input class="form-control mb-1 step-title" placeholder="Step title" />
                                    <input class="form-control step-body" placeholder="Step body" />
                                </div>
                            </div>
                            <button type="button" id="add-step" class="btn btn-sm btn-outline-secondary mt-2">Add Step</button>
                        </div>

                        <div id="type-complete_glossary" class="type-block" style="display:none">
                            <div class="form-group">
                                <label>Items (title and body, one per row)</label>
                                <textarea id="complete-glossary-items" class="form-control" rows="4" placeholder="Title|Body"></textarea>
                                <small class="form-text text-muted">Use pipe "|" to separate title and body per line.</small>
                            </div>
                        </div>

                        <input type="hidden" name="content" id="content-json" />
                        <button class="btn btn-primary">Add Section</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function(){
            const typeSel = document.getElementById('section-type');
            const blocks = document.querySelectorAll('.type-block');
            typeSel.addEventListener('change', ()=>{
                blocks.forEach(b=>b.style.display='none');
                const sel = document.getElementById('type-'+typeSel.value);
                if(sel) sel.style.display='block';
            });

            document.getElementById('add-glossary').addEventListener('click', ()=>{
                const container = document.getElementById('glossary-rows');
                const div = document.createElement('div'); div.className='glossary-row mb-2';
                div.innerHTML = '<input class="form-control mb-1 glossary-term" placeholder="Term" />\n<input class="form-control glossary-def" placeholder="Definition" />';
                container.appendChild(div);
            });

            document.getElementById('add-step').addEventListener('click', ()=>{
                const container = document.getElementById('steps-rows');
                const div = document.createElement('div'); div.className='step-row mb-2';
                div.innerHTML = '<input class="form-control mb-1 step-title" placeholder="Step title" />\n<input class="form-control step-body" placeholder="Step body" />';
                container.appendChild(div);
            });

            document.getElementById('add-section-form').addEventListener('submit', function(e){
                const type = typeSel.value;
                let payload = {};
                if(type==='intro'){
                    const paras = document.getElementById('intro-paragraphs').value.split('\n').map(s=>s.trim()).filter(Boolean);
                    const bullets = document.getElementById('intro-bullets').value.split('\n').map(s=>s.trim()).filter(Boolean);
                    payload = { paragraphs: paras, bullets: bullets };
                } else if(type==='glossary_list'){
                    const terms = Array.from(document.querySelectorAll('.glossary-row')).map(r=>{
                        const t = r.querySelector('.glossary-term').value.trim();
                        const d = r.querySelector('.glossary-def').value.trim();
                        return { term: t, definition: d };
                    }).filter(it=>it.term);
                    payload = terms;
                } else if(type==='steps'){
                    const steps = Array.from(document.querySelectorAll('.step-row')).map(r=>{
                        const t = r.querySelector('.step-title').value.trim();
                        const b = r.querySelector('.step-body').value.trim();
                        return { title: t, body: b };
                    }).filter(it=>it.title);
                    payload = { steps: steps };
                } else if(type==='complete_glossary'){
                    const lines = document.getElementById('complete-glossary-items').value.split('\n').map(s=>s.trim()).filter(Boolean);
                    payload = { items: lines.map(l=>{ const parts=l.split('|'); return { title: parts[0].trim(), body: (parts[1]||'').trim() }; }) };
                }
                document.getElementById('content-json').value = JSON.stringify(payload);
            });

            // SweetAlert delete confirmation for section delete forms
            $(document).on('submit', 'form[data-delete-form]', function(e){
                e.preventDefault();
                const form = this;
                Swal.fire({
                    title: 'Delete section?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Delete'
                }).then((res)=>{
                    if(res.isConfirmed) form.submit();
                });
            });
        })();
    </script>
@endpush
