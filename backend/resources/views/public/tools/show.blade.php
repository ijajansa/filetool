@extends('layouts.public')

@section('content')
<div class="container workspace-page {{ $tool->category->slug !== 'code-formatter-minifier' ? 'tool-page-narrow' : '' }}" data-tone="{{ $tool->category->slug }}">
    <x-catalog-breadcrumbs :items="$seo['breadcrumbs']" />

    <header class="workspace-heading">
        <x-catalog-icon :item="$tool" />
        <h1>{{ $tool->name }}</h1>
        <p>{{ $description }}</p>
    </header>

    @if($operation)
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
            @php
                $minFiles = $limits['min_files'];
                $maxFiles = $limits['max_files'];
                $maxFileBytes = $limits['max_file_bytes'];
                $maxFileSize = round($maxFileBytes / (1024 * 1024), 2);
                $extensions = $tool->allowed_formats ?: \App\Services\ProcessingTools::extensions($tool->python_task);
                $accept = '.'.str_replace(',', ',.', $extensions);
                $fileTypes = strtoupper(str_replace(',', ', ', $extensions));
            @endphp

            <section class="upload-card" aria-labelledby="file-upload-heading">
                <form id="pdf-tool-form" action="{{ route($family.'.web.submit', ['task' => $tool->python_task, 'tool' => $tool->slug]) }}" method="POST"
                      enctype="multipart/form-data" data-min-files="{{ $minFiles }}" data-max-files="{{ $maxFiles }}"
                      data-download-name="{{ $operation['filename'] ?? '' }}" data-max-file-bytes="{{ $maxFileBytes }}"
                      data-max-file-size="{{ $maxFileSize }}" data-max-batch-bytes="{{ $limits['max_batch_bytes'] ?? '' }}"
                      @if(in_array($tool->python_task, ['image_to_pdf', 'smart_scan'], true)) data-reorder-files @endif>
                    @csrf
                    <div class="upload-area" id="upload-area" data-stage="idle">
                        <div class="upload-visual" aria-hidden="true">
                            <span class="upload-orbit"></span>
                            <span class="upload-spark upload-spark-one"></span>
                            <span class="upload-spark upload-spark-two"></span>
                            <span class="upload-spark upload-spark-three"></span>
                            <span class="upload-step-icon"><x-ui-icon name="upload_file" /></span>
                            <span class="upload-sweep"></span>
                        </div>
                        <h2 id="file-upload-heading">{{ isset($operation['multiple']) ? 'Drop your files here' : 'Drop your file here' }}</h2>
                        <p>{{ $fileTypes }} · Up to {{ $maxFileSize }} MB per file
                            @if($family === 'image' && isset($operation['multiple']))
                                · {{ $maxFiles }} files and {{ round($limits['max_batch_bytes'] / 1048576, 2) }} MB per job
                            @endif
                        </p>
                        <button type="button" class="button button-primary" id="choose-file">
                            {{ isset($operation['multiple']) ? 'Choose files' : 'Choose file' }}
                        </button>
                        <div class="upload-feedback" id="upload-feedback" hidden>
                            <progress id="upload-progress" aria-label="Upload progress" max="100" hidden></progress>
                            <span id="upload-caption"></span>
                        </div>
                        <input type="file" hidden id="tool-files"
                               name="{{ isset($operation['multiple']) ? 'files[]' : 'file' }}"
                               accept="{{ $accept }}" @if(isset($operation['multiple'])) multiple @endif>
                    </div>

                    <div class="file-section" id="selected-files" hidden>
                        <div class="file-header">
                            <strong>Selected files</strong>
                            <span id="file-count"></span>
                        </div>
                        <div id="file-list"></div>
                    </div>

                    @if($tool->python_task === 'remove_image_background')
                        <div class="background-previews" id="background-previews" hidden>
                            <figure id="background-before" hidden>
                                <figcaption>Original</figcaption>
                                <img alt="Original uploaded image">
                            </figure>
                            <figure id="background-after" hidden>
                                <figcaption>Background removed</figcaption>
                                <img alt="Result with a transparent background">
                            </figure>
                        </div>
                    @endif

                    @if($tool->python_task === 'smart_scan')
                        <section class="scan-preview" id="scan-preview" aria-labelledby="scan-preview-heading" hidden>
                            <header class="scan-preview-heading">
                                <h2 id="scan-preview-heading">Page preview</h2>
                                <label id="scan-page-control" hidden>
                                    Page <select id="scan-page" aria-label="Preview page"></select>
                                </label>
                            </header>
                            <div class="scan-preview-grid">
                                <figure><figcaption>Original</figcaption><img id="scan-original" alt="Original document photo"></figure>
                                <figure>
                                    <figcaption>Cleaned scan</figcaption>
                                    <div class="scan-result-frame">
                                        <p id="scan-placeholder">The cleaned page appears here after scanning.</p>
                                        <img id="scan-cleaned" alt="Cleaned document scan" hidden>
                                    </div>
                                </figure>
                            </div>
                        </section>
                    @endif

                    @include($family === 'image' ? 'public.tools.image-options' : 'public.tools.options', ['task' => $tool->python_task])

                    <p class="file-error" id="file-error" role="alert" hidden></p>
                    <button type="submit" class="button button-primary run-tool" id="run-tool" disabled>{{ $tool->name }}</button>

                    <div class="processing-status">
                        <p id="job-status" role="status" aria-live="polite"></p>
                        <p id="job-details" hidden></p>
                        <a id="job-download" class="button button-primary" hidden></a>
                    </div>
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
                    <h2 id="related-tools-heading">Related {{ $tool->category->slug === 'document-converter' ? 'document' : ($family === 'image' ? 'image' : 'PDF') }} tools</h2>
                </div>
                <ul class="tool-grid catalog-list" role="list">
                    @foreach($relatedTools as $relatedTool)
                        <li><x-tool-card :tool="$relatedTool" /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        <p class="empty-state">This tool is currently under development.</p>
    @endif
    <x-campaigns :campaigns="$campaigns" />
</div>
@endsection

@if($operation && ! $tool->maintenance_mode && ! $requiresSignIn && ! $unavailable)
    @push('scripts')
        <script src="{{ asset('js/pdf-tool.js') }}" type="module"></script>
    @endpush
@endif
