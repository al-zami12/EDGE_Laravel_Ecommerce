@csrf

<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="name" class="form-label">Name</label>
            <input type="text" id="name" name="name"
                   value="{{ old('name', $product->name) }}"
                   class="form-control @error('name') is-invalid @enderror" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @error('slug')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="5"
                      class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="mb-3">
            <label for="category_id" class="form-label">Category</label>
            <select id="category_id" name="category_id"
                    class="form-select @error('category_id') is-invalid @enderror" required>
                <option value="">Choose...</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected((int) old('category_id', $product->category_id) === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="price" class="form-label">Price</label>
            <div class="input-group">
                <span class="input-group-text">&#2547;</span>
                <input type="number" step="0.01" min="0" id="price" name="price"
                       value="{{ old('price', $product->exists ? number_format($product->price_cents / 100, 2, '.', '') : '') }}"
                       class="form-control @error('price') is-invalid @enderror" required>
                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="stock" class="form-label">Stock</label>
            <input type="number" min="0" id="stock" name="stock"
                   value="{{ old('stock', $product->stock ?? 0) }}"
                   class="form-control @error('stock') is-invalid @enderror" required>
            @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="image" class="form-label">Image</label>
            <input type="file" id="image" name="image" accept="image/*"
                   class="form-control @error('image') is-invalid @enderror">
            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if ($product->image_path)
                <img src="{{ Storage::url($product->image_path) }}" class="img-thumbnail mt-2" style="max-height: 120px;"
                     alt="{{ $product->name }}">
            @endif
        </div>

        <div class="form-check mb-3">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   class="form-check-input" @checked(old('is_active', $product->is_active))>
            <label for="is_active" class="form-check-label">Active</label>
        </div>
    </div>
</div>

<div class="d-flex gap-2">
    <button class="btn btn-primary">Save</button>
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
