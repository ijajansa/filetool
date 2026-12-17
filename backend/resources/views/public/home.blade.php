@extends('layouts.public')

@section('content')
<div class="container">
    <section class="home-hero" aria-labelledby="home-heading">
        <div class="hero-copy">
            <p class="hero-eyebrow"><span></span>One workspace for your everyday tasks</p>
            <h1 id="home-heading">{{ $website['home_heading'] }}@if($website['home_accent'])<br><span>{{ $website['home_accent'] }}</span>@endif</h1>
            <p>{{ $website['home_intro'] }}</p>
            @if($website['show_search'])<x-tool-search />@endif
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="hero-format-stage">
                <span class="hero-orbit hero-orbit--outer"></span>
                <span class="hero-orbit hero-orbit--inner"></span>
                <div class="hero-convert-core">
                    <x-ui-icon name="swap_horiz" />
                    <span>CONVERT</span>
                    <strong>in seconds</strong>
                </div>
                <div class="hero-format-track">
                    <span class="hero-format-orbit-item" style="--orbit-angle: 0deg">
                        <span class="hero-format-card"><span class="hero-format-card-content"><img src="{{ asset('images/file-formats/pdf.png') }}" alt="" width="512" height="512"><small>PDF document</small></span></span>
                    </span>
                    <span class="hero-format-orbit-item" style="--orbit-angle: 90deg">
                        <span class="hero-format-card"><span class="hero-format-card-content"><img src="{{ asset('images/file-formats/jpg.png') }}" alt="" width="512" height="512"><small>JPG image</small></span></span>
                    </span>
                    <span class="hero-format-orbit-item" style="--orbit-angle: 180deg">
                        <span class="hero-format-card"><span class="hero-format-card-content"><img src="{{ asset('images/file-formats/doc.png') }}" alt="" width="512" height="512"><small>DOC document</small></span></span>
                    </span>
                    <span class="hero-format-orbit-item" style="--orbit-angle: 270deg">
                        <span class="hero-format-card"><span class="hero-format-card-content"><img src="{{ asset('images/file-formats/xls.png') }}" alt="" width="512" height="512"><small>XLS spreadsheet</small></span></span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    @if($website['show_featured'])
    <section class="catalog-section" id="featured" aria-labelledby="featured-heading">
        <div class="section-heading">
            <h2 id="featured-heading">Popular tools</h2>
            <a class="section-link" href="{{ route('tools.index') }}">View all tools <x-ui-icon name="arrow_forward" /></a>
        </div>
        @if($featuredTools->isNotEmpty())
            <ul class="tool-grid catalog-list" role="list">
                @foreach($featuredTools as $tool)
                    <li><x-tool-card :tool="$tool" /></li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">No featured tools available right now.</p>
        @endif
    </section>

    @endif

    @if($website['show_categories'])
    <section class="catalog-section" id="categories" aria-labelledby="categories-heading">
        <div class="section-heading">
            <h2 id="categories-heading">Browse by category</h2>
        </div>
        @if($categories->isNotEmpty())
            <ul class="category-grid catalog-list" role="list">
                @foreach($categories as $category)
                    <li>
                        <a class="category-card" href="{{ route('category.show', $category->slug) }}" data-tone="{{ $category->slug }}">
                            <x-catalog-icon :item="$category" />
                            <div>
                                <h3>{{ $category->name }}</h3>
                                <p>{{ $category->tools_count }} {{ Str::plural('tool', $category->tools_count) }}</p>
                            </div>
                            <x-ui-icon name="arrow_forward" class="card-arrow" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state">No categories available right now.</p>
        @endif
    </section>
    @endif

    <section class="tool-guide home-seo-content" aria-labelledby="home-tools-guide-heading">
        <h2 id="home-tools-guide-heading">Free online tools for documents, PDFs, images, code and calculations</h2>
        <p>Use fileTool to handle everyday file tasks and quick calculations in one place. Convert common document formats, organize PDF pages, prepare images for sharing, format or minify source code, and estimate dates, taxes, discounts, loan payments, or interest.</p>

        <div class="home-seo-grid">
            <article>
                <h3>Convert documents and manage PDF files</h3>
                <p>Convert Word, Excel, PowerPoint, text, CSV, JSON, and HTML files to useful formats. PDF tools help you merge or split documents, remove or extract pages, rotate pages, compress files, add watermarks, and work with supported PDF conversions.</p>
                <div class="home-seo-links">
                    @foreach(['document-converter' => 'Document converters', 'organize-pdf' => 'Organize PDF tools', 'convert-pdf' => 'PDF converters', 'optimize-pdf' => 'Compress PDF tools'] as $slug => $label)
                        @if($categories->firstWhere('slug', $slug))
                            <a href="{{ route('category.show', ['slug' => $slug]) }}">{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
            </article>
            <article>
                <h3>Edit, resize and convert images</h3>
                <p>Prepare images for websites, documents, and sharing. Depending on the selected tool, you can resize or crop an image, adjust dimensions, compress large files, convert JPG, PNG, and WebP formats, or create a PDF from image pages.</p>
                <div class="home-seo-links">
                    @foreach(['edit-images' => 'Edit images', 'optimize-images' => 'Compress and optimize images', 'convert-images' => 'Convert images'] as $slug => $label)
                        @if($categories->firstWhere('slug', $slug))
                            <a href="{{ route('category.show', ['slug' => $slug]) }}">{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
            </article>
            <article>
                <h3>Format and minify code online</h3>
                <p>Make JSON, XML, HTML, CSS, JavaScript, and PHP easier to read or share. Formatters organize source code, minifiers remove unnecessary whitespace, and the JSON formatter checks whether pasted input has valid JSON syntax.</p>
                @if($categories->firstWhere('slug', 'code-formatter-minifier'))
                    <div class="home-seo-links"><a href="{{ route('category.show', ['slug' => 'code-formatter-minifier']) }}">Browse code formatters and minifiers</a></div>
                @endif
            </article>
            <article>
                <h3>Calculate dates, tax, payments and interest</h3>
                <p>Use the age, date difference, and days calculators for calendar calculations. Percentage, GST, VAT, and discount calculators help with everyday math, while EMI, loan, simple interest, and compound interest calculators provide planning estimates.</p>
                @if($categories->firstWhere('slug', 'calculator-converter-tools'))
                    <div class="home-seo-links"><a href="{{ route('category.show', ['slug' => 'calculator-converter-tools']) }}">Browse all online calculators</a></div>
                @endif
            </article>
        </div>

        <div class="tool-guide-faqs home-seo-faqs">
            <h3>Frequently asked questions about online tools</h3>
            <article>
                <h4>What can I do with fileTool?</h4>
                <p>You can convert common documents, organize and compress PDFs, edit and convert images, format or minify code, and calculate dates, percentages, tax, discounts, loan payments, or interest.</p>
            </article>
            <article>
                <h4>Do the calculators upload my values?</h4>
                <p>No. Calculator inputs are processed in your browser and are not uploaded for calculation. Loan and interest results are estimates based on the values and assumptions shown by each calculator.</p>
            </article>
            <article>
                <h4>Which file formats are supported?</h4>
                <p>Supported formats vary by tool. Open a tool page to see its accepted file types, upload limits, and available output formats before you start.</p>
            </article>
            <article>
                <h4>Can I use the tools without creating an account?</h4>
                <p>Many tools allow guest use. If a tool requires an account, its page will explain the sign-in requirement before you begin.</p>
            </article>
        </div>
    </section>

    <x-campaigns :campaigns="$campaigns" />
</div>
@endsection
