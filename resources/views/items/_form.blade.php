{{-- Shared by create and edit. Expects: $item, $categories, $action, $method, $submitLabel --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if($method !== 'POST') @method($method) @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel">
                <div class="mb-3">
                    <label for="title" class="form-label">Item name</label>
                    <input id="title" type="text" name="title" maxlength="120" value="{{ old('title', $item->title) }}" class="form-control @error('title') is-invalid @enderror" placeholder="e.g. Canon DSLR camera with 50mm lens" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="category_id" class="form-label">Category</label>
                        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="" disabled @selected(! old('category_id', $item->category_id))>Choose a category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @selected((int) old('category_id', $item->category_id) === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="item_condition" class="form-label">Condition</label>
                        <select id="item_condition" name="item_condition" class="form-select @error('item_condition') is-invalid @enderror" required>
                            @foreach(\App\Models\Item::CONDITIONS as $key => $label)
                                <option value="{{ $key }}" @selected(old('item_condition', $item->item_condition) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('item_condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-1">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="6" maxlength="2000" class="form-control @error('description') is-invalid @enderror" placeholder="What is it, what is included, and anything the borrower should know (care instructions, batteries, pickup details)?" required>{{ old('description', $item->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">At least 10 characters.</div>@enderror
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="panel mb-4">
                <label for="photo" class="form-label">Photo</label>
                <input id="photo" type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="form-control @error('photo') is-invalid @enderror" data-image-input>
                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">JPG, PNG or WebP, up to 2 MB. A clear photo gets more requests.</div>@enderror

                <img data-image-preview class="img-preview" alt="Preview of the selected photo">

                @if($item->photo_url)
                    <div class="mt-3">
                        <div class="small text-muted mb-1">Current photo</div>
                        <img src="{{ $item->photo_url }}" alt="Current photo" class="img-preview show mt-0">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1" @checked(old('remove_photo'))>
                            <label class="form-check-label" for="remove_photo">Remove this photo</label>
                        </div>
                    </div>
                @endif
            </div>

            <div class="panel">
                <div class="form-check form-switch">
                    <input type="hidden" name="is_available" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_available" name="is_available" value="1" @checked(old('is_available', $item->is_available))>
                    <label class="form-check-label fw-semibold" for="is_available">Available to borrow</label>
                </div>
                <div class="form-text">Turn this off while you are using the item yourself. You can switch it back on any time.</div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary btn-lg">{{ $submitLabel }}</button>
        <a href="{{ url()->previous() === url()->current() ? route('items.mine') : url()->previous() }}" class="btn btn-ghost btn-lg">Cancel</a>
    </div>
</form>
