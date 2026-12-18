@extends('layouts.public')

@section('content')
<div class="container workspace-page calculator-page {{ $tool->category->slug !== 'code-formatter-minifier' ? 'tool-page-narrow' : '' }}" data-tone="{{ $tool->category->slug }}">
    <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />

    <header class="workspace-heading">
        <x-catalog-icon :item="$tool" />
        <h1>{{ $tool->name }}</h1>
        <p>{{ $description }}</p>
    </header>

    @if($requiresSignIn)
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
        <section class="calculator-workspace" aria-labelledby="calculator-heading">
            <div class="calculator-workspace-heading">
                <div>
                    <h2 id="calculator-heading">{{ $tool->name }} online</h2>
                    <p>Enter the values below to calculate your result. Your values stay in this browser.</p>
                </div>
                <span class="calculator-local-badge">Runs in your browser</span>
            </div>

            <form id="calculator-form" data-calculator="{{ $tool->python_task }}" novalidate>
                <div class="calculator-fields">
                    @foreach($calculator['fields'] as $field)
                        <label class="calculator-field" for="calc-{{ $field['name'] }}">
                            <span data-field-label="{{ $field['name'] }}">{{ $field['label'] }}</span>
                            @if($field['type'] === 'select')
                                <select id="calc-{{ $field['name'] }}" name="{{ $field['name'] }}">
                                    @foreach($field['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected(($field['default'] ?? null) == $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="calc-{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}"
                                       @if(isset($field['min'])) min="{{ $field['min'] }}" @endif
                                       @if(isset($field['max'])) max="{{ $field['max'] }}" @endif
                                       @if(isset($field['step'])) step="{{ $field['step'] }}" @endif
                                       @if(isset($field['default'])) value="{{ $field['default'] === 'today' ? now()->format('Y-m-d') : $field['default'] }}" @endif
                                       @if($field['required'] ?? false) required @endif>
                            @endif
                        </label>
                    @endforeach
                </div>
                <div class="calculator-actions">
                    <button type="submit" class="button button-primary">Calculate</button>
                    <button type="reset" class="button button-secondary">Reset</button>
                </div>
                <p class="calculator-error" id="calculator-error" role="alert" hidden></p>
            </form>

            <section class="calculator-result" id="calculator-result" aria-live="polite" aria-atomic="true" hidden>
                <h3 id="calculator-result-heading">Result</h3>
                <dl id="calculator-result-values"></dl>
                <p id="calculator-formula" class="calculator-formula"></p>
            </section>
        </section>
    @endif

    <section class="tool-guide calculator-guide" aria-labelledby="tool-guide-heading">
        <h2 id="tool-guide-heading">How to use {{ $tool->name }}</h2>
        <ol>
            @foreach($guide['steps'] as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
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

    @if($relatedTools->isNotEmpty())
        <section class="catalog-section" aria-labelledby="related-tools-heading">
            <div class="section-heading"><h2 id="related-tools-heading">Related calculators</h2></div>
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

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/calculators.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/calculators.js') }}" type="module"></script>
@endpush
