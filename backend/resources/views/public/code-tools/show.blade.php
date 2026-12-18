@extends('layouts.public')

@section('content')
<div class="container workspace-page code-tool-page {{ $tool->category->slug !== 'code-formatter-minifier' ? 'tool-page-narrow' : '' }}" data-tone="{{ $tool->category->slug }}">
    <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />

    <header class="workspace-heading">
        <x-catalog-icon :item="$tool" />
        <h1>{{ $tool->name }}</h1>
        <p>{{ $description }}</p>
    </header>

    @if($unavailable)
        <p class="empty-state" role="status">{{ $unavailable }}</p>
    @elseif($requiresSignIn)
        <div class="empty-state">
            @guest
                <a class="back-link" href="{{ route('customer.login') }}">Sign in to use this tool</a>
            @else
                <p>This account cannot use the tool.</p>
            @endguest
        </div>
    @elseif($tool->maintenance_mode)
        <p class="empty-state" role="status">This tool is temporarily under maintenance.</p>
    @else
        <section class="code-workspace {{ $tool->category->slug === 'developer-generators-converters' ? 'developer-workspace' : '' }}" aria-labelledby="code-workspace-heading">
            <div class="code-workspace-heading">
                <div>
                    <h2 id="code-workspace-heading">{{ $tool->name }} online</h2>
                    <p>{{ $guide['input_help'] ?? 'Enter your content below. Processing is limited to this request.' }}</p>
                </div>
                <span class="code-language-badge">{{ strtoupper($guide['language'] ?? str_replace('_', ' ', $tool->python_task)) }}</span>
            </div>

            <form id="code-tool-form" action="{{ route('code-tools.process', ['slug' => $tool->slug]) }}" method="POST"
                  data-download-name="{{ $tool->slug }}.{{ $guide['extension'] }}"
                  data-tool-name="{{ $tool->name }}" data-tool-task="{{ $tool->python_task }}"
                  data-input-limit="{{ $tool->python_task === 'sitemap_xml_generator' ? 2048 : (in_array($tool->python_task, ['image_to_base64', 'base64_to_image'], true) ? 10000000 : 500000) }}"
                  data-sample="{{ $guide['sample'] }}">
                @csrf
                @if($tool->python_task === 'sitemap_xml_generator')
                    <label class="sitemap-domain-card" for="code-input">
                        <span class="developer-field-eyebrow">START YOUR CRAWL</span>
                        <span class="sitemap-domain-title">Enter your website domain</span>
                        <span class="sitemap-domain-count" id="input-size">0 / 2,048</span>
                        <span class="sitemap-domain-control">
                            <span aria-hidden="true">⌕</span>
                            <input id="code-input" name="content" type="text" inputmode="url" required maxlength="2048"
                                   autocomplete="url" placeholder="https://yourdomain.com" value=""
                                   data-code-input aria-describedby="sitemap-crawl-note">
                        </span>
                        <span class="sitemap-crawl-note" id="sitemap-crawl-note">We’ll follow internal links and build a sitemap from up to 50 pages on this domain.</span>
                    </label>
                    <div class="code-editor-grid developer-output-grid developer-single-output">
                        <label class="code-editor-panel developer-output-panel" for="code-output">
                            <span class="code-editor-label"><span>Generated sitemap.xml</span><span id="output-size">Ready</span></span>
                            <textarea id="code-output" readonly spellcheck="false" aria-label="Generated XML sitemap"
                                      placeholder="Your crawled pages will appear here…"></textarea>
                        </label>
                    </div>
                @elseif($tool->python_task === 'image_to_base64')
                    <label class="image-upload-card" for="image-file">
                        <input id="image-file" type="file" accept="image/*" aria-describedby="image-upload-note">
                        <span class="image-upload-icon" aria-hidden="true">↑</span>
                        <span class="image-upload-title">Drop an image here or <strong>browse files</strong></span>
                        <span class="image-upload-note" id="image-upload-note">PNG, JPG, GIF, WebP or SVG · encoded locally in your browser</span>
                    </label>
                    <figure class="image-source-card" id="image-source-card" hidden>
                        <img id="image-source-preview" alt="Selected local image preview">
                        <figcaption id="image-source-name">Selected image</figcaption>
                    </figure>
                    <div class="code-editor-grid developer-output-grid">
                        <label class="code-editor-panel developer-input-panel" for="code-input">
                            <span class="code-editor-label"><span>Image data URI</span><span id="input-size">0 / {{ number_format(10000000) }}</span></span>
                            <textarea id="code-input" name="content" maxlength="10000000" required spellcheck="false"
                                      autocomplete="off" autocapitalize="off" data-code-input
                                      placeholder="Choose an image above or paste a data:image/... URI…"></textarea>
                        </label>
                        <label class="code-editor-panel developer-output-panel" for="code-output">
                            <span class="code-editor-label"><span>Base64 output</span><span id="output-size">Ready</span></span>
                            <textarea id="code-output" readonly spellcheck="false" aria-label="Base64 image output"
                                      placeholder="Your encoded image will appear here…"></textarea>
                        </label>
                    </div>
                @else
                    <div class="code-editor-grid developer-output-grid">
                        <label class="code-editor-panel developer-input-panel" for="code-input">
                            <span class="code-editor-label"><span>{{ $tool->python_task === 'sitemap_xml_generator' ? 'Website domain' : 'Input' }}</span><span id="input-size">0 / {{ number_format(in_array($tool->python_task, ['image_to_base64', 'base64_to_image'], true) ? 10000000 : 500000) }}</span></span>
                            <textarea id="code-input" name="content" maxlength="{{ in_array($tool->python_task, ['image_to_base64', 'base64_to_image'], true) ? 10000000 : 500000 }}" required spellcheck="false"
                                      autocomplete="off" autocapitalize="off" data-code-input
                                      placeholder="{{ $guide['placeholder'] ?? 'Paste '.strtolower($guide['language'] ?? 'code').' here…' }}"></textarea>
                        </label>
                        <label class="code-editor-panel developer-output-panel" for="code-output">
                            <span class="code-editor-label"><span>Output</span><span id="output-size">Ready</span></span>
                            <textarea id="code-output" readonly spellcheck="false" aria-label="{{ $tool->category->slug === 'developer-generators-converters' ? 'Generated output' : 'Formatted code output' }}"
                                      placeholder="Your result will appear here…"></textarea>
                        </label>
                    </div>
                @endif
                @if($tool->python_task === 'base64_to_image')
                    <figure class="decoded-image-card" id="decoded-image-card" hidden>
                        <figcaption>Image preview</figcaption>
                        <img id="decoded-image-preview" alt="Decoded Base64 image preview">
                    </figure>
                @endif

                <div class="code-tool-actions">
                    <button type="submit" class="button button-primary" id="code-run">
                        {{ $tool->name }}
                    </button>
                    <button type="button" class="button button-secondary" id="code-sample">Load sample</button>
                    <button type="button" class="button button-secondary" id="code-copy" disabled>Copy output</button>
                    <button type="button" class="button button-secondary" id="code-download" disabled>Download</button>
                    <button type="button" class="button button-secondary" id="code-clear">Clear</button>
                </div>
                <p class="code-tool-status" id="code-status" role="status" aria-live="polite"></p>
                <p class="file-error" id="code-error" role="alert" hidden></p>
            </form>
        </section>
    @endif

    @if($guide)
        <section class="tool-guide" aria-labelledby="tool-guide-heading">
            <h2 id="tool-guide-heading">How to use {{ $tool->name }}</h2>
            <ol>
                @foreach($guide['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            @isset($guide['note'])
                <p>{{ $guide['note'] }}</p>
            @endisset
            @isset($guide['overview'])
                <div class="tool-guide-details">
                    <h3>About {{ $tool->name }}</h3>
                    <p>{{ $guide['overview'] }}</p>
                </div>
            @endisset
            @if(!empty($guide['faqs']))
                <div class="tool-guide-faqs">
                    <h3>Frequently asked questions</h3>
                    @foreach($guide['faqs'] as $faq)
                        <article>
                            <h4>{{ $faq['question'] }}</h4>
                            <p>{{ $faq['answer'] }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if($relatedTools->isNotEmpty())
        <section class="catalog-section" aria-labelledby="related-tools-heading">
            <div class="section-heading">
                <h2 id="related-tools-heading">Related code and developer tools</h2>
            </div>
            <ul class="tool-grid catalog-list" role="list">
                @foreach($relatedTools as $relatedTool)
                    <li><x-tool-card :tool="$relatedTool" /></li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-campaigns :campaigns="$campaigns" />
</div>
@endsection

@if(! $unavailable && ! $requiresSignIn && ! $tool->maintenance_mode)
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/code-tools.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/code-tools.js') }}" type="module"></script>
    @endpush
@endif
