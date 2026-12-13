@php
    $colorValue = old('color', $category->color ?? '#0F5B4D');
@endphp
<div class="mb-3">
    <label for="cat-name" class="form-label">Name</label>
    <input id="cat-name" type="text" name="name" maxlength="60" value="{{ old('name', $category->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="cat-icon" class="form-label">Icon</label>
    <select id="cat-icon" name="icon" class="form-select @error('icon') is-invalid @enderror" required>
        @foreach(\App\Models\Category::ICONS as $class => $label)
            <option value="{{ $class }}" @selected(old('icon', $category->icon ?? 'bi-box-seam') === $class)>{{ $label }}</option>
        @endforeach
    </select>
    @error('icon')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div>
    <label for="cat-color" class="form-label">Colour</label>
    <div class="d-flex gap-2">
        <input type="color" class="form-control form-control-color color-input" style="max-width:64px" value="{{ $colorValue }}" data-color-sync="#cat-color" aria-label="Pick a colour">
        <input id="cat-color" type="text" name="color" value="{{ $colorValue }}" maxlength="7" pattern="#[0-9a-fA-F]{6}" class="form-control @error('color') is-invalid @enderror" required>
    </div>
    @error('color')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
