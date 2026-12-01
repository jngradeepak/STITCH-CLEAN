@extends('layouts.app')

@section('title', 'Add Customer')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('customers.index') }}" class="text-sm text-slate-400 hover:text-white">&larr; Back to Customers</a>
        <h1 class="mt-2 text-2xl font-bold text-white">New Customer</h1>

        <form method="POST" action="{{ route('customers.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            @include('customers._form', ['submitLabel' => 'Create Customer'])
        </form>
    </div>
@endsection
