@extends('admin.layout')

@section('admin-title', 'Edit category')

@section('admin-content')
<form action="{{ route('admin.categories.update', $category) }}" method="POST">
    @method('PUT')
    @include('admin.categories._form')
</form>
@endsection
