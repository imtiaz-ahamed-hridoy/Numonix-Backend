@extends('backend.app')
@section('title', 'Edit Learning Group')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Edit Learning Group</h4>
                <a href="{{ route('learning-group.index') }}" class="btn btn-outline-secondary">← Back</a>
            </div>
            <div class="card-body">
                <form action="{{ route('learning-group.update', $group->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="case_study" @selected($group->category === 'case_study')>Case Study</option>
                                <option value="fnh_architecture" @selected($group->category === 'fnh_architecture')>FNH Architecture</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Label <span class="text-danger">*</span></label>
                            <input type="text" name="label" class="form-control" value="{{ old('label', $group->label) }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Color <small class="text-muted fw-normal">(hex)</small></label>
                            <input type="color" name="color" class="form-control form-control-color" value="{{ old('color', $group->color ?? '#059669') }}">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label fw-semibold">Description</label>
                            <input type="text" name="description" class="form-control" value="{{ old('description', $group->description) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Group Order</label>
                            <input type="number" min="0" name="group_order" class="form-control" value="{{ old('group_order', $group->group_order) }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Is Premium? (Requires Subscription)</label>
                            <select name="is_premium" class="form-select">
                                <option value="0" @selected(!$group->is_premium)>No (Free)</option>
                                <option value="1" @selected($group->is_premium)>Yes (Locked)</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-success">💾 Update Group</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
