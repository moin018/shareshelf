@extends('layouts.app')

@section('title', 'List an item')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>List an item</h1>
        <p>Tell your community what you are happy to lend.</p>
    </div>
    @include('items._form', [
        'action' => route('items.store'),
        'method' => 'POST',
        'submitLabel' => 'List item',
    ])
</div>
@endsection
