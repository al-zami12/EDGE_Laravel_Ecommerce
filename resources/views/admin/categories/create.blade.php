@extends('admin.layout')

@section('admin-title', 'New category')

@section('admin-content')
<form action="{{ route('admin.categories.store') }}" method="POST">
    @include('admin.categories._form')
</form>
@endsection
