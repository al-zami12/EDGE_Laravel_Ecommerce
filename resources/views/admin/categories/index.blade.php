@extends('admin.layout')

@section('admin-title', 'Categories')

@section('admin-actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">New category</a>
@endsection

@section('admin-content')
@if ($categories->isEmpty())
    <div class="alert alert-info">No categories yet.</div>
@else
    <table class="table align-middle">
        <thead>
            <tr>
                <th>Name</th>
                <th>Slug</th>
                <th class="text-end">Products</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($categories as $category)
                <tr>
                    <td>{{ $category->name }}</td>
                    <td><code>{{ $category->slug }}</code></td>
                    <td class="text-end">{{ $category->products_count }}</td>
                    <td class="text-end">
                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('admin.categories.edit', $category) }}"
                               class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                  onsubmit="return confirm('Deleting this category also deletes its {{ $category->products_count }} product(s). Continue?');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{ $categories->links() }}
@endif
@endsection
