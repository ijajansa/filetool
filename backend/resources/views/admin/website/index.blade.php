@extends('layouts.admin')
@section('title', 'Website Settings')
@section('section', 'Website Settings')

@section('content')
<div class="admin-editor website-editor">
    <header class="admin-page-heading">
        <div>
            <h1>Website Settings</h1>
            <p>Manage the public site’s branding, content, and navigation.</p>
        </div>
        <a class="button admin-button-secondary" href="{{ route('home') }}">View website</a>
    </header>

    <x-admin.alerts />

    <nav class="website-settings-nav" aria-label="Settings sections">
        <a href="#branding">Branding</a>
        <a href="#homepage">Homepage</a>
        <a href="#navigation">Navigation</a>
        <a href="#contact-settings">Contact and social</a>
        <a href="#legal-pages">Legal pages</a>
        <a href="#access-settings">Access</a>
    </nav>

    <form class="admin-panel admin-editor-form" method="POST" action="{{ route('admin.website.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        <fieldset class="admin-form-section" id="branding">
            <legend>Branding and language</legend>
            <div class="admin-form-grid">
                <label class="admin-field">Website name
                    <input name="name" maxlength="60" value="{{ old('name', $website['name']) }}" required>
                </label>
                <label class="admin-field">Website language
                    <input name="language" maxlength="35" value="{{ old('language', $website['language']) }}" required>
                    <small>Use a language code such as en or en-GB. Update the editable copy to match.</small>
                </label>
                <label class="admin-field admin-field-wide">Website description
                    <textarea name="description" rows="2" maxlength="160" required>{{ old('description', $website['description']) }}</textarea>
                    <small>Used in the homepage’s search and social metadata.</small>
                </label>

                @foreach(['logo' => 'Logo', 'favicon' => 'Favicon'] as $type => $label)
                    <div class="website-asset">
                        <img src="{{ \App\Services\WebsiteSettings::assetUrl($type, $website) }}" alt="Current {{ strtolower($label) }}" width="48" height="48">
                        <div>
                            <label class="admin-field">{{ $label }}
                                <input name="{{ $type }}_upload" type="file" accept="{{ $type === 'logo' ? 'image/png,image/jpeg,image/webp' : 'image/png' }}">
                                <small>{{ $type === 'logo' ? 'PNG, JPG or WebP up to 1.5 MB and 1200 × 1200 px.' : 'Square PNG from 16 to 512 px, up to 256 KB.' }}</small>
                            </label>
                            @if($website[$type])
                                <label class="admin-check">
                                    <input name="reset_{{ $type }}" type="checkbox" value="1" @checked(old('reset_'.$type))>
                                    Restore default {{ strtolower($label) }}
                                </label>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="admin-form-section" id="homepage">
            <legend>Homepage</legend>
            <div class="admin-form-grid">
                <label class="admin-field admin-field-wide">Homepage SEO title
                    <input name="home_title" maxlength="72" value="{{ old('home_title', $website['home_title']) }}" required>
                </label>
                <label class="admin-field">Main heading
                    <input name="home_heading" maxlength="100" value="{{ old('home_heading', $website['home_heading']) }}" required>
                </label>
                <label class="admin-field">Heading second line
                    <input name="home_accent" maxlength="60" value="{{ old('home_accent', $website['home_accent']) }}">
                </label>
                <label class="admin-field admin-field-wide">Homepage introduction
                    <textarea name="home_intro" rows="3" maxlength="420" required>{{ old('home_intro', $website['home_intro']) }}</textarea>
                </label>
            </div>
            <div class="admin-check-group">
                @foreach(['show_search' => 'Show tool search', 'show_featured' => 'Show popular tools', 'show_categories' => 'Show categories'] as $key => $label)
                    <label class="admin-check">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $website[$key]))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="admin-form-section" id="navigation">
            <legend>Header and footer</legend>
            <p>Links appear in the order listed. Use a site path such as /tool/merge-pdf or a full HTTPS URL.</p>
            <div class="admin-form-grid">
                @foreach(['header' => 'Header links', 'footer' => 'Footer links'] as $location => $label)
                    <details class="website-links-editor" open>
                        <summary>{{ $label }}</summary>
                        @for($row = 0; $row < 6; $row++)
                            @php($link = old($location.'_links.'.$row, $website[$location.'_links'][$row] ?? []))
                            <div class="website-link-fields">
                                <label class="admin-field">Label {{ $row + 1 }}
                                    <input name="{{ $location }}_links[{{ $row }}][label]" maxlength="35" value="{{ $link['label'] ?? '' }}">
                                </label>
                                <label class="admin-field">Link {{ $row + 1 }}
                                    <input name="{{ $location }}_links[{{ $row }}][url]" maxlength="500" value="{{ $link['url'] ?? '' }}">
                                </label>
                            </div>
                        @endfor
                    </details>
                @endforeach
                <label class="admin-field admin-field-wide">Footer text
                    <input name="footer_text" maxlength="160" value="{{ old('footer_text', $website['footer_text']) }}">
                </label>
            </div>
        </fieldset>

        <fieldset class="admin-form-section" id="contact-settings">
            <legend>Contact and social</legend>
            <div class="admin-form-grid">
                <label class="admin-field">Public email
                    <input type="email" name="contact_email" maxlength="254" value="{{ old('contact_email', $website['contact_email']) }}">
                </label>
                <label class="admin-field">Public phone
                    <input type="tel" name="contact_phone" maxlength="40" value="{{ old('contact_phone', $website['contact_phone']) }}">
                </label>
                <label class="admin-field">Public address
                    <textarea name="contact_address" rows="2" maxlength="250">{{ old('contact_address', $website['contact_address']) }}</textarea>
                </label>
                <label class="admin-field">Contact page introduction
                    <textarea name="contact_intro" rows="2" maxlength="320" required>{{ old('contact_intro', $website['contact_intro']) }}</textarea>
                </label>
                @foreach(config('website.social_networks') as $network => $label)
                    <label class="admin-field">{{ $label }} URL
                        <input type="url" name="social_links[{{ $network }}]" maxlength="500" value="{{ old('social_links.'.$network, $website['social_links'][$network] ?? '') }}">
                    </label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="admin-form-section" id="legal-pages">
            <legend>Privacy Policy and Terms</legend>
            <p>Separate paragraphs with blank lines. Start a heading with <code>##</code> and put it on its own line.</p>
            @foreach(['privacy' => 'Privacy Policy', 'terms' => 'Terms of Use'] as $page => $label)
                <details class="website-links-editor">
                    <summary>{{ $label }} <span class="admin-muted">· {{ $website[$page.'_published'] ? 'Published' : 'Draft' }}</span></summary>
                    <div class="admin-form-grid">
                        <label class="admin-field">{{ $label }} title
                            <input name="{{ $page }}_title" maxlength="72" required value="{{ old($page.'_title', $website[$page.'_title']) }}">
                        </label>
                        <label class="admin-field">{{ $label }} SEO description
                            <input name="{{ $page }}_description" maxlength="160" required value="{{ old($page.'_description', $website[$page.'_description']) }}">
                        </label>
                        <label class="admin-field admin-field-wide">{{ $label }} content
                            <textarea name="{{ $page }}_body" rows="10" maxlength="25000" required>{{ old($page.'_body', $website[$page.'_body']) }}</textarea>
                        </label>
                        <label class="admin-check admin-field-wide">
                            <input type="hidden" name="{{ $page }}_published" value="0">
                            <input type="checkbox" name="{{ $page }}_published" value="1" @checked(old($page.'_published', $website[$page.'_published']))>
                            Publish {{ $label }}
                        </label>
                        @if($website[$page.'_published'])
                            <a href="{{ route('website.'.$page) }}">View published page</a>
                        @endif
                    </div>
                </details>
            @endforeach
        </fieldset>

        <div class="admin-form-actions">
            <button type="submit" class="button button-primary">Save website settings</button>
        </div>
    </form>

    <section class="admin-panel admin-editor-form website-access" id="access-settings" aria-labelledby="website-access-heading">
        <h2 id="website-access-heading">Registration, guests and maintenance</h2>
        <dl>
            <div><dt>Registration</dt><dd>{{ $platform['registration_enabled'] ? 'Enabled' : 'Disabled' }}</dd></div>
            <div><dt>Guest processing</dt><dd>{{ $platform['guest_enabled'] ? 'Enabled' : 'Disabled' }}</dd></div>
            <div><dt>Emergency maintenance</dt><dd>{{ $platform['emergency_maintenance'] ? 'On' : 'Off' }}</dd></div>
        </dl>
        <a class="button admin-button-secondary" href="{{ route('admin.system.index') }}">Open system controls</a>
    </section>
</div>
@endsection
