@extends('layouts.admin')

@section('title', 'Edit tool')
@section('section', 'Tools')

@section('content')
    @include('admin.tools.form', ['tool' => $tool, 'categories' => $categories])
@endsection
