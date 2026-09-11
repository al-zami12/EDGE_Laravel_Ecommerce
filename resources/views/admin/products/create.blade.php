@extends('admin.layout')

@section('admin-title', 'New product')

@section('admin-content')
<form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
    @include('admin.products._form')
</form>
@endsection
