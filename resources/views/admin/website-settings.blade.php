@extends('layouts.app')

@section('title', 'Website Settings — Super Admin')

@section('content')
    @php
        $headerLinks = old('header_links', $website['header_nav_links']);
        if (! is_array($headerLinks)) {
            $headerLinks = $website['header_nav_links'];
        }
        $footerLinks = old('footer_links', $website['footer_links']);
        if (! is_array($footerLinks)) {
            $footerLinks = $website['footer_links'];
        }
        $featureItems = old('feature_items', $website['features_items']);
        if (! is_array($featureItems)) {
            $featureItems = $website['features_items'];
        }
    @endphp

    <div class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Website Settings</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Customize your public storefront logo, favicon, announcement message, header, hero messages, features, and footer.
                </p>
                @include('admin._settings-nav')
            </div>

            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Preview Storefront &nearr;
            </a>
        </div>

        <form method="POST" action="{{ route('admin.website-settings.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Branding & Logo --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Branding, Logo &amp; Favicon</h2>
                    <p class="text-xs text-slate-500">Shown across the public homepage, login/register screens, and Super Admin console.</p>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="site_name" class="block text-sm font-medium text-slate-600">Website / Brand Name</label>
                        <input id="site_name" name="site_name" type="text" required
                               value="{{ old('site_name', $website['site_name']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="site_tagline" class="block text-sm font-medium text-slate-600">Site Tagline</label>
                        <input id="site_tagline" name="site_tagline" type="text"
                               value="{{ old('site_tagline', $website['site_tagline']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="site_logo_text" class="block text-sm font-medium text-slate-600">Monogram / Fallback Badge</label>
                        <input id="site_logo_text" name="site_logo_text" type="text" maxlength="10"
                               value="{{ old('site_logo_text', $website['site_logo_text']) }}"
                               placeholder="S&amp;C"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center gap-4">
                            @if ($website['site_logo_path'])
                                <img src="{{ asset('storage/' . $website['site_logo_path']) }}" alt="{{ $website['site_name'] }}"
                                     class="h-14 w-auto max-w-28 rounded-xl border border-slate-200 bg-white object-contain p-1">
                            @else
                                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-950 text-sm font-extrabold text-white">
                                    {{ $website['site_logo_text'] }}
                                </span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <label for="site_logo" class="block text-sm font-medium text-slate-700">Website Logo Image</label>
                                <input id="site_logo" name="site_logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                       class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                                <p class="mt-1 text-[11px] text-slate-500">PNG, JPG, WEBP or SVG (max 2MB).</p>
                            </div>
                        </div>
                        @if ($website['site_logo_path'])
                            <label class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-rose-600">
                                <input type="checkbox" name="remove_site_logo" value="1" class="rounded border-slate-300 text-rose-600">
                                Remove current logo image
                            </label>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center gap-4">
                            @if ($website['site_favicon_path'])
                                <img src="{{ asset('storage/' . $website['site_favicon_path']) }}" alt="Favicon"
                                     class="h-14 w-14 rounded-xl border border-slate-200 bg-white object-contain p-2">
                            @else
                                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-400">
                                    ICO
                                </span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <label for="site_favicon" class="block text-sm font-medium text-slate-700">Browser Favicon</label>
                                <input id="site_favicon" name="site_favicon" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/x-icon,.ico"
                                       class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                                <p class="mt-1 text-[11px] text-slate-500">PNG, ICO, or SVG (max 1MB).</p>
                            </div>
                        </div>
                        @if ($website['site_favicon_path'])
                            <label class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-rose-600">
                                <input type="checkbox" name="remove_site_favicon" value="1" class="rounded border-slate-300 text-rose-600">
                                Remove current favicon
                            </label>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 2. Announcement / Banner Message --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Top Announcement &amp; Auth Notice Messages</h2>
                        <p class="text-xs text-slate-500">Display a top banner message on the homepage or an informational notice on login/register pages.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="website_announcement_enabled" value="1"
                               @checked(old('website_announcement_enabled', $website['announcement_enabled'] ? '1' : '0') == '1')
                               class="rounded border-slate-300 text-blue-700">
                        Show Top Announcement Bar
                    </label>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label for="website_announcement_text" class="block text-sm font-medium text-slate-600">Announcement Message</label>
                        <input id="website_announcement_text" name="website_announcement_text" type="text"
                               value="{{ old('website_announcement_text', $website['announcement_text']) }}"
                               placeholder="e.g. Welcome! Launch your tailoring or dry-cleaning shop with a 30-day free trial."
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="website_announcement_link_text" class="block text-sm font-medium text-slate-600">Banner Link Text (Optional)</label>
                        <input id="website_announcement_link_text" name="website_announcement_link_text" type="text"
                               value="{{ old('website_announcement_link_text', $website['announcement_link_text']) }}"
                               placeholder="Start Trial"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="website_announcement_link_url" class="block text-sm font-medium text-slate-600">Banner Link URL (Optional)</label>
                        <input id="website_announcement_link_url" name="website_announcement_link_url" type="text"
                               value="{{ old('website_announcement_link_url', $website['announcement_link_url']) }}"
                               placeholder="/register or #pricing"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div class="sm:col-span-3">
                        <label for="website_auth_notice" class="block text-sm font-medium text-slate-600">Login / Register Page Message (Optional)</label>
                        <input id="website_auth_notice" name="website_auth_notice" type="text"
                               value="{{ old('website_auth_notice', $website['auth_notice']) }}"
                               placeholder="Shown as a helpful notice banner on Sign In, Register, and Password Reset pages"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>
            </section>

            {{-- 3. Header Settings --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Header &amp; Navigation</h2>
                        <p class="text-xs text-slate-500">Manage navigation menu links, sign-in/CTA button text, and language switcher visibility.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="website_header_show_locale" value="1"
                               @checked(old('website_header_show_locale', $website['header_show_locale'] ? '1' : '0') == '1')
                               class="rounded border-slate-300 text-blue-700">
                        Show Language Switcher (EN/हिं)
                    </label>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="website_header_login_text" class="block text-sm font-medium text-slate-600">Header Sign In Button Text</label>
                        <input id="website_header_login_text" name="website_header_login_text" type="text"
                               value="{{ old('website_header_login_text', $website['header_login_text']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="website_header_cta_text" class="block text-sm font-medium text-slate-600">Header Primary Button Text</label>
                        <input id="website_header_cta_text" name="website_header_cta_text" type="text"
                               value="{{ old('website_header_cta_text', $website['header_cta_text']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-700">Header Navigation Links</span>
                        <button type="button" id="add-header-link-btn"
                                class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                            + Add Link
                        </button>
                    </div>
                    <div id="header-links-list" class="mt-3 space-y-2.5">
                        @foreach ($headerLinks as $idx => $link)
                            <div class="grid gap-2 sm:grid-cols-12" data-link-row>
                                <input type="text" name="header_links[{{ $idx }}][label]" value="{{ $link['label'] ?? '' }}"
                                       placeholder="Label (e.g. Features)"
                                       class="sm:col-span-5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                <input type="text" name="header_links[{{ $idx }}][url]" value="{{ $link['url'] ?? '' }}"
                                       placeholder="URL (e.g. #features or /login)"
                                       class="sm:col-span-6 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900">
                                <button type="button" onclick="this.closest('[data-link-row]').remove()"
                                        class="sm:col-span-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                    &times;
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 4. Hero Section --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Hero Banner &amp; Welcome Message</h2>
                    <p class="text-xs text-slate-500">Main headline, intro message, and action buttons at the top of the landing page.</p>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="website_hero_badge" class="block text-sm font-medium text-slate-600">Hero Badge Text</label>
                        <input id="website_hero_badge" name="website_hero_badge" type="text"
                               value="{{ old('website_hero_badge', $website['hero_badge']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="website_hero_title" class="block text-sm font-medium text-slate-600">Hero Main Heading</label>
                        <input id="website_hero_title" name="website_hero_title" type="text" required
                               value="{{ old('website_hero_title', $website['hero_title']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>

                    <div>
                        <label for="website_hero_subtitle" class="block text-sm font-medium text-slate-600">Hero Subtitle / Message</label>
                        <textarea id="website_hero_subtitle" name="website_hero_subtitle" rows="3"
                                  class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('website_hero_subtitle', $website['hero_subtitle']) }}</textarea>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="website_hero_primary_cta_text" class="block text-sm font-medium text-slate-600">Primary Button Text</label>
                            <input id="website_hero_primary_cta_text" name="website_hero_primary_cta_text" type="text"
                                   value="{{ old('website_hero_primary_cta_text', $website['hero_primary_cta_text']) }}"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="website_hero_primary_cta_url" class="block text-sm font-medium text-slate-600">Primary Button URL (Optional, defaults to Register)</label>
                            <input id="website_hero_primary_cta_url" name="website_hero_primary_cta_url" type="text"
                                   value="{{ old('website_hero_primary_cta_url', $website['hero_primary_cta_url']) }}"
                                   placeholder="{{ route('register', [], false) }}"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="website_hero_secondary_cta_text" class="block text-sm font-medium text-slate-600">Secondary Button Text</label>
                            <input id="website_hero_secondary_cta_text" name="website_hero_secondary_cta_text" type="text"
                                   value="{{ old('website_hero_secondary_cta_text', $website['hero_secondary_cta_text']) }}"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="website_hero_secondary_cta_url" class="block text-sm font-medium text-slate-600">Secondary Button URL (Optional, defaults to Sign In)</label>
                            <input id="website_hero_secondary_cta_url" name="website_hero_secondary_cta_url" type="text"
                                   value="{{ old('website_hero_secondary_cta_url', $website['hero_secondary_cta_url']) }}"
                                   placeholder="{{ route('login', [], false) }}"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5. Features, Workflows & Pricing Sections --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Features, Workflows &amp; Pricing Sections</h2>
                        <p class="text-xs text-slate-500">Toggle sections on or off and edit section headings and feature cards.</p>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs font-semibold text-slate-700">
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5">
                            <input type="checkbox" name="website_show_features" value="1"
                                   @checked(old('website_show_features', $website['show_features'] ? '1' : '0') == '1')
                                   class="rounded border-slate-300 text-blue-700">
                            Features
                        </label>
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5">
                            <input type="checkbox" name="website_show_workflows" value="1"
                                   @checked(old('website_show_workflows', $website['show_workflows'] ? '1' : '0') == '1')
                                   class="rounded border-slate-300 text-blue-700">
                            Workflows
                        </label>
                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5">
                            <input type="checkbox" name="website_show_pricing" value="1"
                                   @checked(old('website_show_pricing', $website['show_pricing'] ? '1' : '0') == '1')
                                   class="rounded border-slate-300 text-blue-700">
                            Pricing
                        </label>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="website_features_title" class="block text-sm font-medium text-slate-600">Features Section Title</label>
                        <input id="website_features_title" name="website_features_title" type="text"
                               value="{{ old('website_features_title', $website['features_title']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="website_features_subtitle" class="block text-sm font-medium text-slate-600">Features Section Subtitle</label>
                        <input id="website_features_subtitle" name="website_features_subtitle" type="text"
                               value="{{ old('website_features_subtitle', $website['features_subtitle']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-700">Feature Cards</span>
                        <button type="button" id="add-feature-card-btn"
                                class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                            + Add Feature Card
                        </button>
                    </div>
                    <div id="feature-cards-list" class="mt-3 space-y-3">
                        @foreach ($featureItems as $idx => $item)
                            <div class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12" data-feature-row>
                                <input type="text" name="feature_items[{{ $idx }}][badge]" value="{{ $item['badge'] ?? '' }}"
                                       placeholder="Category Badge"
                                       class="sm:col-span-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900">
                                <input type="text" name="feature_items[{{ $idx }}][title]" value="{{ $item['title'] ?? '' }}"
                                       placeholder="Feature Title"
                                       class="sm:col-span-4 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                <input type="text" name="feature_items[{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}"
                                       placeholder="Short Description"
                                       class="sm:col-span-4 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                <button type="button" onclick="this.closest('[data-feature-row]').remove()"
                                        class="sm:col-span-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                    &times;
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                    <div>
                        <label for="website_workflow_1_title" class="block text-sm font-medium text-slate-600">Workflow Card 1 Title</label>
                        <input id="website_workflow_1_title" name="website_workflow_1_title" type="text"
                               value="{{ old('website_workflow_1_title', $website['workflow_1_title']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        <label for="website_workflow_1_description" class="mt-3 block text-xs font-medium text-slate-600">Workflow Card 1 Steps</label>
                        <textarea id="website_workflow_1_description" name="website_workflow_1_description" rows="2"
                                  class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('website_workflow_1_description', $website['workflow_1_description']) }}</textarea>
                    </div>

                    <div>
                        <label for="website_workflow_2_title" class="block text-sm font-medium text-slate-600">Workflow Card 2 Title</label>
                        <input id="website_workflow_2_title" name="website_workflow_2_title" type="text"
                               value="{{ old('website_workflow_2_title', $website['workflow_2_title']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        <label for="website_workflow_2_description" class="mt-3 block text-xs font-medium text-slate-600">Workflow Card 2 Steps</label>
                        <textarea id="website_workflow_2_description" name="website_workflow_2_description" rows="2"
                                  class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('website_workflow_2_description', $website['workflow_2_description']) }}</textarea>
                    </div>
                </div>

                <div class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
                    <div>
                        <label for="website_pricing_title" class="block text-sm font-medium text-slate-600">Pricing Section Title</label>
                        <input id="website_pricing_title" name="website_pricing_title" type="text"
                               value="{{ old('website_pricing_title', $website['pricing_title']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="website_pricing_subtitle" class="block text-sm font-medium text-slate-600">Pricing Section Subtitle</label>
                        <input id="website_pricing_subtitle" name="website_pricing_subtitle" type="text"
                               value="{{ old('website_pricing_subtitle', $website['pricing_subtitle']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="website_pricing_cta_text" class="block text-sm font-medium text-slate-600">Plan Card Button Text</label>
                        <input id="website_pricing_cta_text" name="website_pricing_cta_text" type="text"
                               value="{{ old('website_pricing_cta_text', $website['pricing_cta_text']) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>
            </section>

            {{-- 6. Footer & Contact & SEO --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Footer, Contact Info &amp; SEO</h2>
                    <p class="text-xs text-slate-500">Manage footer description, links, support details, and copyright text (supports <code class="font-mono">{year}</code> and <code class="font-mono">{site_name}</code>).</p>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="website_footer_description" class="block text-sm font-medium text-slate-600">Footer About / Description</label>
                        <textarea id="website_footer_description" name="website_footer_description" rows="2"
                                  class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('website_footer_description', $website['footer_description']) }}</textarea>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="website_contact_email" class="block text-sm font-medium text-slate-600">Support Email (Optional)</label>
                            <input id="website_contact_email" name="website_contact_email" type="email"
                                   value="{{ old('website_contact_email', $website['contact_email']) }}"
                                   placeholder="support@yourdomain.com"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="website_contact_phone" class="block text-sm font-medium text-slate-600">Support Phone / WhatsApp (Optional)</label>
                            <input id="website_contact_phone" name="website_contact_phone" type="text"
                                   value="{{ old('website_contact_phone', $website['contact_phone']) }}"
                                   placeholder="+91 98765 43210"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="website_contact_address" class="block text-sm font-medium text-slate-600">Address (Optional)</label>
                            <input id="website_contact_address" name="website_contact_address" type="text"
                                   value="{{ old('website_contact_address', $website['contact_address']) }}"
                                   placeholder="City, Country"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-700">Footer Links</span>
                            <button type="button" id="add-footer-link-btn"
                                    class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                + Add Footer Link
                            </button>
                        </div>
                        <div id="footer-links-list" class="mt-3 space-y-2.5">
                            @foreach ($footerLinks as $idx => $link)
                                <div class="grid gap-2 sm:grid-cols-12" data-link-row>
                                    <input type="text" name="footer_links[{{ $idx }}][label]" value="{{ $link['label'] ?? '' }}"
                                           placeholder="Label (e.g. Pricing)"
                                           class="sm:col-span-5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                    <input type="text" name="footer_links[{{ $idx }}][url]" value="{{ $link['url'] ?? '' }}"
                                           placeholder="URL (e.g. #pricing or https://...)"
                                           class="sm:col-span-6 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900">
                                    <button type="button" onclick="this.closest('[data-link-row]').remove()"
                                            class="sm:col-span-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        &times;
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="website_footer_copyright" class="block text-sm font-medium text-slate-600">Footer Copyright Text</label>
                            <input id="website_footer_copyright" name="website_footer_copyright" type="text"
                                   value="{{ old('website_footer_copyright', $website['footer_copyright']) }}"
                                   placeholder="© {year} {site_name}. All rights reserved."
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="website_footer_bottom_note" class="block text-sm font-medium text-slate-600">Footer Right Note (Optional)</label>
                            <input id="website_footer_bottom_note" name="website_footer_bottom_note" type="text"
                                   value="{{ old('website_footer_bottom_note', $website['footer_bottom_note']) }}"
                                   placeholder="e.g. Made for Tailors & Dry Cleaners"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label for="website_meta_description" class="block text-sm font-medium text-slate-600">SEO Meta Description (Optional)</label>
                        <textarea id="website_meta_description" name="website_meta_description" rows="2"
                                  class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('website_meta_description', $website['meta_description']) }}</textarea>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-950 px-6 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    Save Website Settings
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            function bindDynamicList(buttonId, containerId, prefix) {
                const btn = document.getElementById(buttonId);
                const container = document.getElementById(containerId);
                if (!btn || !container) return;

                let nextIdx = container.children.length + 100;
                btn.addEventListener('click', function () {
                    const row = document.createElement('div');
                    row.className = 'grid gap-2 sm:grid-cols-12';
                    row.setAttribute('data-link-row', '');
                    row.innerHTML =
                        '<input type="text" name="' + prefix + '[' + nextIdx + '][label]" placeholder="Label" class="sm:col-span-5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">' +
                        '<input type="text" name="' + prefix + '[' + nextIdx + '][url]" placeholder="URL (e.g. #pricing or /login)" class="sm:col-span-6 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono text-slate-900">' +
                        '<button type="button" onclick="this.closest(\'[data-link-row]\').remove()" class="sm:col-span-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">&times;</button>';
                    container.appendChild(row);
                    nextIdx++;
                });
            }

            bindDynamicList('add-header-link-btn', 'header-links-list', 'header_links');
            bindDynamicList('add-footer-link-btn', 'footer-links-list', 'footer_links');

            const addFeatureBtn = document.getElementById('add-feature-card-btn');
            const featureList = document.getElementById('feature-cards-list');
            if (addFeatureBtn && featureList) {
                let nextFeatureIdx = featureList.children.length + 100;
                addFeatureBtn.addEventListener('click', function () {
                    const row = document.createElement('div');
                    row.className = 'grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12';
                    row.setAttribute('data-feature-row', '');
                    row.innerHTML =
                        '<input type="text" name="feature_items[' + nextFeatureIdx + '][badge]" placeholder="Category Badge" class="sm:col-span-3 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-900">' +
                        '<input type="text" name="feature_items[' + nextFeatureIdx + '][title]" placeholder="Feature Title" class="sm:col-span-4 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">' +
                        '<input type="text" name="feature_items[' + nextFeatureIdx + '][description]" placeholder="Short Description" class="sm:col-span-4 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">' +
                        '<button type="button" onclick="this.closest(\'[data-feature-row]\').remove()" class="sm:col-span-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">&times;</button>';
                    featureList.appendChild(row);
                    nextFeatureIdx++;
                });
            }
        })();
    </script>
@endsection
