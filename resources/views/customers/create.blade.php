@extends('layouts.app')

@section('title', 'Add Customer')

@section('content')
    <div class="max-w-2xl">
        <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; Back to Customers</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">New Customer</h1>

        <form method="POST" action="{{ route('customers.store') }}" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            @include('customers._form', ['submitLabel' => 'Create Customer'])
        </form>
    </div>
@endsection
