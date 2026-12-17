@extends('layouts.public')

@section('content')
<div class="container workspace-page code-tool-page" data-tone="{{ $tool->category->slug }}">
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
        <section class="code-workspace" aria-labelledby="code-workspace-heading">
            <div class="code-workspace-heading">
                <div>
                    <h2 id="code-workspace-heading">{{ $tool->name }} online</h2>
                    <p>Paste source code below. Your input is processed for this request and is not added to a public history.</p>
                </div>
                <span class="code-language-badge">{{ strtoupper($guide['language'] ?? str_replace('_', ' ', $tool->python_task)) }}</span>
            </div>

            <form id="code-tool-form" action="{{ route('code-tools.process', ['slug' => $tool->slug]) }}" method="POST"
                  data-download-name="{{ $tool->slug }}.{{ $guide['extension'] }}"
                  data-tool-name="{{ $tool->name }}" data-sample="{{ $guide['sample'] }}">
                @csrf
                <div class="code-editor-grid">
                    <label class="code-editor-panel" for="code-input">
                        <span class="code-editor-label"><span>Input</span><span id="input-size">0 / 500,000</span></span>
                        <textarea id="code-input" name="content" maxlength="500000" required spellcheck="false"
                                  autocomplete="off" autocapitalize="off" data-code-input
                                  placeholder="Paste {{ strtolower($guide['language'] ?? 'code') }} here…"></textarea>
                    </label>
                    <label class="code-editor-panel" for="code-output">
                        <span class="code-editor-label"><span>Output</span><span id="output-size">Ready</span></span>
                        <textarea id="code-output" readonly spellcheck="false" aria-label="Formatted code output"
                                  placeholder="Your result will appear here…"></textarea>
                    </label>
                </div>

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
