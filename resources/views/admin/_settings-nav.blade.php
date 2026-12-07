<div class="mt-4 flex flex-wrap gap-2">
    <a href="{{ route('admin.settings.edit') }}"
       class="rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ request()->routeIs('admin.settings.*') ? 'bg-blue-950 text-white shadow-xs' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
        {{ __('Gateway & Platform Settings') }}
    </a>
    <a href="{{ route('admin.website-settings.edit') }}"
       class="rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ request()->routeIs('admin.website-settings.*') ? 'bg-blue-950 text-white shadow-xs' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
        {{ __('Website Settings (Logo, Header, Footer)') }}
    </a>
    <a href="{{ route('admin.smtp-settings.edit') }}"
       class="rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ request()->routeIs('admin.smtp-settings.*') ? 'bg-blue-950 text-white shadow-xs' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
        {{ __('SMTP & Email Settings') }}
    </a>
</div>
