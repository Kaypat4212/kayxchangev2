<div class="row g-3">
    <div class="col-12 col-md-6">
        <label class="form-label" for="{{ $prefix }}-label">Link name</label>
        <input class="form-control" id="{{ $prefix }}-label" name="label" value="{{ old('label', $values['label'] ?? $values->label ?? '') }}" maxlength="50" required>
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="{{ $prefix }}-url">Destination</label>
        <input class="form-control" id="{{ $prefix }}-url" name="url" value="{{ old('url', $values['url'] ?? $values->url ?? '') }}" placeholder="/blog or https://example.com" maxlength="500" required>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
        <label class="form-label" for="{{ $prefix }}-icon">Bootstrap icon class</label>
        <input class="form-control" id="{{ $prefix }}-icon" name="icon" value="{{ old('icon', $values['icon'] ?? $values->icon ?? 'bi bi-link-45deg') }}" placeholder="bi bi-newspaper" maxlength="60">
        <div class="form-text">Example: <code>bi bi-newspaper</code></div>
    </div>
    <div class="col-6 col-sm-3 col-lg-2">
        <label class="form-label" for="{{ $prefix }}-audience">Show to</label>
        <select class="form-select" id="{{ $prefix }}-audience" name="audience" required>
            @foreach(['all' => 'Everyone', 'guest' => 'Guests', 'user' => 'Signed-in users'] as $value => $label)
                <option value="{{ $value }}" @selected(old('audience', $values['audience'] ?? $values->audience ?? 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-sm-3 col-lg-2">
        <label class="form-label" for="{{ $prefix }}-order">Position</label>
        <input type="number" class="form-control" id="{{ $prefix }}-order" name="sort_order" value="{{ old('sort_order', $values['sort_order'] ?? $values->sort_order ?? 0) }}" min="0" max="65535" inputmode="numeric">
    </div>
    <div class="col-12 col-lg-4 d-flex align-items-end">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="{{ $prefix }}-active" name="is_active" value="1" @checked(old('is_active', $values['is_active'] ?? $values->is_active ?? true))>
            <label class="form-check-label" for="{{ $prefix }}-active">Show this link in navigation</label>
        </div>
    </div>
</div>
