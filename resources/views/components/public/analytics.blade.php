@once
    @php($analytics = app(\App\Services\PublicAnalytics::class)->forPage(request()))
    @if ($analytics)
        <meta name="referrer" content="no-referrer">
        <script>
            (() => {
                const analytics = {{ \Illuminate\Support\Js::from($analytics) }};
                window.dataLayer = window.dataLayer || [];
                function gtag() { window.dataLayer.push(arguments); }

                gtag('consent', 'default', {
                    ad_storage: 'denied',
                    ad_user_data: 'denied',
                    ad_personalization: 'denied',
                });
                gtag('js', new Date());
                gtag('config', analytics.id, {
                    send_page_view: false,
                    page_location: analytics.pageLocation,
                    page_title: analytics.pageTitle,
                    page_referrer: '',
                    ignore_referrer: true,
                    allow_google_signals: false,
                    allow_ad_personalization_signals: false,
                });

                function sendEvent(name, parameters = {}) {
                    gtag('event', name, { ...parameters, send_to: analytics.id });
                }

                sendEvent('page_view');
                if (analytics.successEvent) {
                    sendEvent(analytics.successEvent);
                }

                const startedForms = new WeakSet();
                function trackFormStart(event) {
                    const field = event.target;
                    if (!event.isTrusted || !(field instanceof Element)
                        || !field.matches('input:not([type=hidden]), select, textarea')) {
                        return;
                    }

                    const form = field.closest('form[data-ga4-form]');
                    if (form && !startedForms.has(form)) {
                        startedForms.add(form);
                        sendEvent('form_start', { form_id: form.dataset.ga4Form });
                    }
                }

                document.addEventListener('input', trackFormStart, true);
                document.addEventListener('change', trackFormStart, true);

                const tag = document.createElement('script');
                tag.async = true;
                tag.referrerPolicy = 'no-referrer';
                tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(analytics.id);
                document.head.append(tag);
            })();
        </script>
    @endif
@endonce
