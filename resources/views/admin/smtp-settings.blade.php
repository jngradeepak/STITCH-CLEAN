@extends('layouts.app')

@section('title', __('SMTP & Email Settings') . ' — ' . __('Super Admin'))

@section('content')
    @php
        $isSmtpConfigured = $mailMailer === 'smtp' && ! empty($mailHost) && ! empty($mailFromAddress);
    @endphp

    <div class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('SMTP & Email Settings') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Configure outgoing email server credentials for password resets and platform emails. Password stays encrypted and is preserved if left blank.') }}
                </p>
                @include('admin._settings-nav')
            </div>

            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $isSmtpConfigured ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                {{ $isSmtpConfigured ? 'SMTP Active' : 'Mailer: ' . strtoupper($mailMailer) }}
            </span>
        </div>

        <form method="POST" action="{{ route('admin.smtp-settings.update') }}" class="mt-6 space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Mail Server Configuration</h2>
                        <p class="text-xs text-slate-500">Overrides <code class="font-mono">.env</code> defaults at runtime without server restarts.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-[11px] font-medium text-slate-500">Quick Fill:</span>
                        <button type="button" data-smtp-preset data-host="smtp.gmail.com" data-port="587" data-encryption="tls"
                                class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Gmail (587)
                        </button>
                        <button type="button" data-smtp-preset data-host="smtp.hostinger.com" data-port="465" data-encryption="smtps"
                                class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Hostinger (465)
                        </button>
                        <button type="button" data-smtp-preset data-host="smtp-relay.brevo.com" data-port="587" data-encryption="tls"
                                class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Brevo (587)
                        </button>
                        <button type="button" data-smtp-preset data-host="sandbox.smtp.mailtrap.io" data-port="2525" data-encryption="tls"
                                class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                            Mailtrap (2525)
                        </button>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-4">
                    <div>
                        <label for="mail_mailer" class="block text-sm font-medium text-slate-600">Mail Driver</label>
                        <select id="mail_mailer" name="mail_mailer"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            <option value="smtp" @selected(old('mail_mailer', $mailMailer) === 'smtp')>SMTP</option>
                            <option value="log" @selected(old('mail_mailer', $mailMailer) === 'log')>Log (Testing / Local)</option>
                            <option value="sendmail" @selected(old('mail_mailer', $mailMailer) === 'sendmail')>Sendmail</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="mail_host" class="block text-sm font-medium text-slate-600">SMTP Host</label>
                        <input id="mail_host" name="mail_host" type="text"
                               value="{{ old('mail_host', $mailHost) }}"
                               placeholder="smtp.gmail.com"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="mail_port" class="block text-sm font-medium text-slate-600">SMTP Port</label>
                        <input id="mail_port" name="mail_port" type="number" min="1" max="65535"
                               value="{{ old('mail_port', $mailPort) }}"
                               placeholder="587"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="mail_encryption" class="block text-sm font-medium text-slate-600">Encryption</label>
                        <select id="mail_encryption" name="mail_encryption"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            <option value="tls" @selected(old('mail_encryption', $mailEncryption) === 'tls')>TLS / STARTTLS (Port 587 / 2525)</option>
                            <option value="smtps" @selected(old('mail_encryption', $mailEncryption) === 'smtps')>SSL / TLS (Port 465)</option>
                            <option value="" @selected(old('mail_encryption', $mailEncryption) === '')>Auto (Based on Port)</option>
                            <option value="none" @selected(old('mail_encryption', $mailEncryption) === 'none')>None (Plain SMTP)</option>
                        </select>
                    </div>

                    <div>
                        <label for="mail_username" class="block text-sm font-medium text-slate-600">SMTP Username</label>
                        <input id="mail_username" name="mail_username" type="text" autocomplete="off"
                               value="{{ old('mail_username', $mailUsername) }}"
                               placeholder="your-email@gmail.com"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="mail_password" class="block text-sm font-medium text-slate-600">SMTP Password / App Password</label>
                            <span class="text-[11px] {{ $configured['mail_password'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['mail_password'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="mail_password" name="mail_password" type="password" autocomplete="new-password"
                               placeholder="{{ $configured['mail_password'] ? 'Leave blank to keep existing password' : 'Enter SMTP password' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="mail_from_address" class="block text-sm font-medium text-slate-600">From Email Address</label>
                        <input id="mail_from_address" name="mail_from_address" type="email" required
                               value="{{ old('mail_from_address', $mailFromAddress) }}"
                               placeholder="noreply@yourdomain.com"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="mail_from_name" class="block text-sm font-medium text-slate-600">From Name</label>
                        <input id="mail_from_name" name="mail_from_name" type="text" required
                               value="{{ old('mail_from_name', $mailFromName) }}"
                               placeholder="Stitch &amp; Clean"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="mail_ehlo_domain" class="block text-sm font-medium text-slate-600">EHLO Domain (Optional)</label>
                        <input id="mail_ehlo_domain" name="mail_ehlo_domain" type="text"
                               value="{{ old('mail_ehlo_domain', $mailEhloDomain) }}"
                               placeholder="yourdomain.com"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-950 px-6 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Save SMTP Settings') }}
                </button>
            </div>
        </form>

        {{-- Send Test Email --}}
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('Send Test Email') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Save your SMTP settings first, then send a test email to verify delivery.') }}</p>
            </div>

            <form method="POST" action="{{ route('admin.smtp-settings.test') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[260px] flex-1">
                    <label for="test_email" class="block text-sm font-medium text-slate-600">{{ __('Recipient Email Address') }}</label>
                    <input id="test_email" name="test_email" type="email" required
                           value="{{ old('test_email', auth()->user()?->email) }}"
                           placeholder="admin@yourdomain.com"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <button type="submit" class="rounded-lg border border-blue-200 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-800 hover:bg-blue-100">
                    {{ __('Send Test Email') }}
                </button>
            </form>
        </section>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-smtp-preset]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('mail_mailer').value = 'smtp';
                    document.getElementById('mail_host').value = btn.getAttribute('data-host') || '';
                    document.getElementById('mail_port').value = btn.getAttribute('data-port') || '587';
                    document.getElementById('mail_encryption').value = btn.getAttribute('data-encryption') || 'tls';
                });
            });
        })();
    </script>
@endsection
