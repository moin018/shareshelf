@extends('layouts.app')

@section('title', 'Edit category')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Edit category</h1>
        <p>{{ $category->name }}</p>
    </div>

    @include('partials.admin-nav')

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="panel" style="max-width:520px" novalidate>
        @csrf @method('PUT')
        @include('admin.categories._fields', ['category' => $category])
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>
@endsection
