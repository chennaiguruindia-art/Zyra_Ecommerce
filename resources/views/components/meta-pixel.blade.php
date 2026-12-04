<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ config('meta.pixel_id') }}');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={{ config('meta.pixel_id') }}&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->

<!-- ZYRA Meta event helper – normalizes value/currency and shares eventID with CAPI. -->
<script>
window.zyraMeta = window.zyraMeta || {
    sanitize(data) {
        const payload = Object.assign({}, data || {});
        const hasValue = payload.value !== undefined && payload.value !== null && payload.value !== '';
        const numericValue = hasValue ? Math.round(Number(payload.value) * 100) / 100 : 0;

        if (Number.isFinite(numericValue) && numericValue > 0) {
            payload.value = numericValue;
            const rawCurrency = typeof payload.currency === 'string' ? payload.currency : 'INR';
            const cleanCurrency = rawCurrency.replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 3);
            payload.currency = cleanCurrency.length === 3 ? cleanCurrency : 'INR';
        } else {
            // Meta requires value > 0 whenever value/currency are supplied.
            delete payload.value;
            delete payload.currency;
        }

        if (Array.isArray(payload.content_ids)) {
            payload.content_ids = payload.content_ids
                .map(id => String(id).trim())
                .filter(Boolean);
        }

        return payload;
    },
    track(eventName, data, eventId) {
        if (typeof fbq !== 'function') return false;
        try {
            const payload = this.sanitize(data);
            if (eventId) {
                fbq('track', eventName, payload, { eventID: eventId });
            } else {
                fbq('track', eventName, payload);
            }
            return true;
        } catch (e) {
            return false;
        }
    },
    purchaseEventId(orderNumber) {
        return 'zyra-purchase-' + orderNumber;
    }
};
</script>
