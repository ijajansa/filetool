@extends('layouts.admin')

@section('title', 'Edit category')
@section('section', 'Categories')

@section('content')
    @include('admin.categories.form', ['category' => $category])
@endsection
