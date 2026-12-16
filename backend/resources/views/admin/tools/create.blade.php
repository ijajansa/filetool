@extends('layouts.admin')

@section('title', 'Add tool')
@section('section', 'Tools')

@section('content')
    @include('admin.tools.form', ['tool' => null, 'categories' => $categories])
@endsection
