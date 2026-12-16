@props(['title', 'description'])

<div class="container customer-entry">
    <div class="customer-auth-shell">
        <section class="customer-auth-content" aria-labelledby="customer-auth-heading">
            <header class="customer-auth-heading">
                <h1 id="customer-auth-heading">{{ $title }}</h1>
                <p>{{ $description }}</p>
            </header>
            {{ $slot }}
        </section>

        <aside class="customer-auth-art">
            <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900">
            <div>
                <h2>Keep track of your work</h2>
                <p>Save processing history when you choose and manage your account in one place.</p>
            </div>
        </aside>
    </div>
</div>
