@extends('layouts.admin')

@section('title', 'Add category')
@section('section', 'Categories')

@section('content')
    @include('admin.categories.form', ['category' => null])
@endsection
