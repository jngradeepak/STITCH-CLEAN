@extends('layouts.app')

@section('title', 'Edit Customer')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('customers.show', $customer) }}" class="text-sm text-slate-400 hover:text-white">&larr; Back to Profile</a>
        <h1 class="mt-2 text-2xl font-bold text-white">Edit {{ $customer->name }}</h1>

        <form method="POST" action="{{ route('customers.update', $customer) }}" class="mt-6 space-y-4 rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            @method('PUT')
            @include('customers._form', ['customer' => $customer, 'submitLabel' => 'Save Changes'])
        </form>
    </div>
@endsection
