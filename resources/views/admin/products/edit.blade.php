@extends('admin.layout')

@section('admin-title', 'Edit product')

@section('admin-content')
<form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
    @method('PUT')
    @include('admin.products._form')
</form>
@endsection
