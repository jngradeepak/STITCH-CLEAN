@csrf
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-slate-600">Customer Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $customer->name ?? '') }}" required
               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
    </div>
    <div>
        <label for="phone" class="block text-sm font-medium text-slate-600">Mobile Number</label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $customer->phone ?? '') }}" required
               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="alternate_phone" class="block text-sm font-medium text-slate-600">Alternate Mobile (Optional)</label>
        <input id="alternate_phone" name="alternate_phone" type="text" value="{{ old('alternate_phone', $customer->alternate_phone ?? '') }}"
               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
    </div>
    <div>
        <label for="email" class="block text-sm font-medium text-slate-600">Email (Optional)</label>
        <input id="email" name="email" type="email" value="{{ old('email', $customer->email ?? '') }}"
               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
    </div>
</div>

<div>
    <label for="address" class="block text-sm font-medium text-slate-600">Address (Optional)</label>
    <textarea id="address" name="address" rows="2"
              class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('address', $customer->address ?? '') }}</textarea>
</div>

<div>
    <label for="notes" class="block text-sm font-medium text-slate-600">Customer Preference Notes</label>
    <textarea id="notes" name="notes" rows="2" placeholder="e.g., Prefers slim fit shirts, calls before delivery"
              class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('notes', $customer->notes ?? '') }}</textarea>
</div>

<button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
    {{ $submitLabel }}
</button>
