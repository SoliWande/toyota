<x-dealer-registration.layout title="Bảo mật thông tin" :rules="true" description="Bảo mật thông tin">
    <div class="dr-container dr-full-rules">
        <header class="dr-rules-heading">
            <h1 id="privacy-title">Bảo mật thông tin</h1>
        </header>
        <article class="dr-rules-document" aria-labelledby="privacy-title">
            <section>
                <div>
                    @include('campaign.partials.privacy-content')
                </div>
            </section>
        </article>
    </div>
</x-dealer-registration.layout>
