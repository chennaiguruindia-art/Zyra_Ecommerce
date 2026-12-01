@extends('layouts.app')

@section('title', 'Frequently Asked Questions (FAQ) | ZYRA Lifestyle')
@section('meta_description', 'Find instant answers to common questions regarding shipping, returns, exchange, order modification, sizing, payments, and discounts at ZYRA Lifestyle.')

@push('schema')
    {!! \App\Support\Seo::breadcrumbSchema([
        ['name' => 'Home', 'url' => \App\Support\Seo::url('/')],
        ['name' => 'FAQ'],
    ]) !!}
    {!! \App\Support\Seo::faqSchema([
        [
            'question' => 'Where do you ship and is shipping free?',
            'answer' => 'We ship across India. Shipping is completely free inside Tamil Nadu on all orders.'
        ],
        [
            'question' => "What is ZYRA's Return and Exchange policy?",
            'answer' => "We do not offer cash refunds of any kind. Normal Purchases (without festive sales, offers, or coupons): both Return and Exchange are applicable for size/fit issues, color mismatch, dress tears/defects, or wrong items, provided you raise the request within 24-48 hours of delivery with a mandatory continuous, unedited open-box (unboxing) video and original tags/packing intact. Festive & Offer Purchases (sale, promotional offers, or coupon orders): strictly No Return — Exchange is applicable ONLY if the dress arrives torn/damaged or you receive the wrong dress, with a mandatory continuous open-box proof video from parcel opening."
        ],
        [
            'question' => 'Is Cash on Delivery (COD) available?',
            'answer' => 'Currently, Cash on Delivery (COD) is not available. It will be available very soon.'
        ],
        [
            'question' => 'How do I choose the correct size?',
            'answer' => "Our garments are tailored according to standard Indian women's sizing from XS (32) to XXL (42). Click the 'Size Chart' button on any product details page for exact bust, waist, and hip measurements in inches."
        ],
        [
            'question' => 'Can I modify my order after placing it?',
            'answer' => 'Yes. Orders can be modified within 2 hours of placing them. Simply call or email our customer service team and we will help you.'
        ],
        [
            'question' => 'How do I get promo discount coupons?',
            'answer' => 'Promo coupons are announced on our social media pages. Keep an eye on our social handles once we update them for a limited time.'
        ]
    ]) !!}
@endpush

@section('content')

<x-breadcrumb :items="[['label' => 'FAQ', 'url' => '']]" />

<div class="container py-5">
    
    <div class="row mb-5 text-center">
        <div class="col-lg-8 mx-auto">
            <span class="text-uppercase small fw-bold text-muted">Help & Information</span>
            <h1 class="display-6 fw-bold mt-1 mb-2">Frequently Asked Questions</h1>
            <p class="text-muted">Everything you need to know about shipping, delivery, returns, exchanges, and sizing at ZYRA.</p>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            
            <div class="accordion zyra-accordion" id="zyraFaqAccordion">
                
                <!-- 1. Shipping -->
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden shadow-sm" id="shipping">
                    <h2 class="accordion-header" id="headingShipping">
                        <button class="accordion-button fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseShipping" aria-expanded="true" aria-controls="collapseShipping">
                            <i class="bi bi-truck me-2 text-dark"></i> Where do you ship and is shipping free?
                        </button>
                    </h2>
                    <div id="collapseShipping" class="accordion-collapse collapse show" aria-labelledby="headingShipping" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">
                            We ship <strong>across India</strong> to all states and union territories.<br><br>
                            &bull; <strong>Free Shipping:</strong> Shipping is completely free inside <strong>Tamil Nadu</strong> on all orders.
                        </div>
                    </div>
                </div>

                <!-- 2. Returns & Exchange -->
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden shadow-sm" id="returns">
                    <h2 class="accordion-header" id="headingReturns">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseReturns" aria-expanded="false" aria-controls="collapseReturns">
                            <i class="bi bi-arrow-repeat me-2 text-dark"></i> What is ZYRA's Return and Exchange policy?
                        </button>
                    </h2>
                    <div id="collapseReturns" class="accordion-collapse collapse" aria-labelledby="headingReturns" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">

                            <div class="alert alert-light border-start border-warning border-3 rounded-3 mb-3">
                                <p class="fw-bold text-dark mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> The short version</p>
                                <p class="mb-0"><strong>We do not offer cash refunds of any kind.</strong> If you ordered the wrong size or the wrong item, we will exchange it for you — but the money does not come back, by cash, card, UPI or bank transfer.</p>
                            </div>

                            <!-- Policy Breakdown: Festive/Offer vs Normal Purchase -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="h-100 p-3 rounded-3 border" style="background-color: #FFFDF7; border-color: #F3D9B1 !important;">
                                        <span class="badge bg-danger text-white mb-2">Festive / Offer Purchases</span>
                                        <p class="fw-bold text-dark mb-2">No Return — Exchange Only (Strict Conditions)</p>
                                        <ul class="mb-0 ps-3">
                                            <li class="mb-1">For items purchased during a <strong>Festive Sale, Special Offer, or with a Coupon / Discount</strong>, <strong>no return or refund</strong> is applicable.</li>
                                            <li class="mb-1"><strong>Only Exchange</strong> is applicable, strictly if the dress arrives <strong>torn / damaged</strong> or you received the <strong>wrong dress</strong>.</li>
                                            <li>A <strong>continuous open-box (unboxing) proof video</strong> from start to finish is mandatory.</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="h-100 p-3 rounded-3 border" style="background-color: #F8FBF9; border-color: #C7E3D1 !important;">
                                        <span class="badge bg-success text-white mb-2">Normal Purchases (Without Offer)</span>
                                        <p class="fw-bold text-dark mb-2">Return &amp; Exchange Applicable</p>
                                        <ul class="mb-0 ps-3">
                                            <li class="mb-1">For regular orders placed <strong>without festive sales, offers, or coupons</strong>, both <strong>Return and Exchange</strong> are applicable.</li>
                                            <li class="mb-1">Covered for <strong>Size / Fit issues</strong>, <strong>Color mismatch / issues</strong>, <strong>Dress tears / defects</strong>, or <strong>Wrong item received</strong>.</li>
                                            <li><strong>Mandatory Condition:</strong> A clear, unedited <strong>open-box (unboxing) proof video</strong> is required.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Mandatory Open-Box Video Rule -->
                            <div class="alert alert-light border-start border-danger border-3 rounded-3 mb-3">
                                <p class="fw-bold text-dark mb-1"><i class="bi bi-camera-video-fill text-danger me-1"></i> Mandatory Open-Box (Unboxing) Video Proof</p>
                                <p class="mb-1">An <strong>unboxing video from opening the sealed parcel</strong> is compulsory for every Return or Exchange request (both Normal and Festive/Offer purchases):</p>
                                <ul class="mb-0 ps-3">
                                    <li>Start recording <strong>before opening</strong> the sealed package, clearly showing the outer parcel, intact seal, and shipping label / Order ID.</li>
                                    <li>Record the opening and full inspection of the garment (<strong>size tag, fit/color issue, wrong dress, or any tear/damage</strong>) in <strong>one continuous, unedited video</strong> without cuts or pauses.</li>
                                    <li>Requests without a complete parcel-opening proof video <strong>cannot be approved</strong>.</li>
                                </ul>
                            </div>

                            <p class="fw-bold text-dark">What You Can Ask For</p>
                            <ul class="mb-0">
                                <li><strong>Normal Purchase (Without Offer):</strong> Return or Exchange for <strong>size/fit issues</strong>, <strong>color issues</strong>, <strong>dress tears/defects</strong>, or <strong>wrong dress received</strong> (with mandatory open-box video).</li>
                                <li><strong>Festive / Offer Purchase:</strong> <strong>Exchange only</strong> — strictly if the dress is <strong>torn/damaged</strong> or you received the <strong>wrong dress</strong> (with mandatory open-box video).</li>
                            </ul>

                            <p class="fw-bold text-dark mt-3">How the Price Difference Works</p>
                            <p>An exchange is settled by adjusting the value of what you send back against what you receive. No part of the purchase price is returned to you.</p>
                            <ul>
                                <li><strong>Exchanging for a higher-priced item?</strong> You pay the difference before the replacement is dispatched.</li>
                                <li><strong>Exchanging for a lower-priced item?</strong> The difference is <strong>forfeited</strong> — it is not refunded and not carried forward as store credit.</li>
                            </ul>
                            <p class="mb-0">For example, suppose you buy a product for <strong>₹10</strong> and realise afterwards that it is the wrong choice. You may still exchange it. A <strong>₹10</strong> replacement settles the exchange at exactly nothing more to pay. A <strong>₹15</strong> replacement means paying <strong>₹5</strong> more. A <strong>₹8</strong> replacement leaves <strong>₹2 with us — and that ₹2 is not refunded</strong>.</p>

                            <p class="fw-bold text-dark mt-3">Return &amp; Exchange Eligibility</p>
                            <ul class="mb-0">
                                <li>The request must be raised within <strong>24–48 hours of delivery</strong>.</li>
                                <li>A <strong>continuous, unedited open-box (unboxing) video</strong> must be shared as proof.</li>
                                <li>The product must be unused, unwashed, unworn, and free from stains, perfume, makeup or post-delivery damage.</li>
                                <li>Returned in original condition with tags, packing &amp; accessories (if any) intact.</li>
                                <li><strong>Festive / Offer / Coupon orders:</strong> No return allowed; only exchange is allowed in case of a <strong>torn/damaged dress or wrong item</strong> backed by open-box proof video.</li>
                            </ul>

                            <p class="fw-bold text-dark mt-3">How to Start a Return or Exchange</p>
                            <p>Email <strong><a href="mailto:order@shopwithzyra.in" class="text-decoration-underline">order@shopwithzyra.in</a></strong> or call <strong><a href="tel:+919884875555" class="text-decoration-underline">+91 98841 25555</a></strong> with your <strong>Order ID</strong> and <strong>open-box proof video</strong>, within the 24–48 hour window above. We will verify your video and confirm eligibility, then share the <strong>return address and packing instructions</strong>. Items sent back without prior approval will not be accepted, and you are responsible for getting the parcel to us safely.</p>

                            <p class="fw-bold text-dark mt-3">Damages, Dress Tears, and Wrong Items Received</p>
                            <p class="mb-0">Please record an unboxing video as you open your parcel. If an item reaches you <strong>torn, defective, damaged, wrong color/size, or simply not what you ordered</strong>, share the open-box video immediately and we will put it right. For verified torn or wrong-item deliveries (including festive/offer orders), we will arrange an exchange at no extra cost to you.</p>

                            <p class="fw-bold text-dark mt-3">What Cannot Be Returned or Exchanged</p>
                            <ul class="mb-0">
                                <li>Requests submitted <strong>without a continuous, unedited open-box (unboxing) proof video</strong>.</li>
                                <li><strong>Festive / Offer / Sale / Coupon items</strong> for size preference or change-of-mind (only torn/damaged or wrong dress with unboxing video is eligible for exchange).</li>
                                <li>Items that have been worn, washed, altered or damaged after delivery.</li>
                                <li>Items raised for return or exchange after the <strong>24–48 hour</strong> delivery window has closed.</li>
                            </ul>

                        </div>
                    </div>
                </div>

                <!-- 3. Cash on Delivery -->
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden shadow-sm">
                    <h2 class="accordion-header" id="headingCod">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCod" aria-expanded="false" aria-controls="collapseCod">
                            <i class="bi bi-credit-card me-2 text-dark"></i> Is Cash on Delivery (COD) available?
                        </button>
                    </h2>
                    <div id="collapseCod" class="accordion-collapse collapse" aria-labelledby="headingCod" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">
                            Currently, <strong>Cash on Delivery (COD)</strong> is not available. <br><br>We are working on it — it will be available <strong>very soon</strong>. Keep an eye on our social media pages for updates.
                        </div>
                    </div>
                </div>

                <!-- 4. Sizing -->
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden shadow-sm">
                    <h2 class="accordion-header" id="headingSizing">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSizing" aria-expanded="false" aria-controls="collapseSizing">
                            <i class="bi bi-rulers me-2 text-dark"></i> How do I choose the correct size?
                        </button>
                    </h2>
                    <div id="collapseSizing" class="accordion-collapse collapse" aria-labelledby="headingSizing" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">
                            Our garments are tailored according to standard Indian women's sizing from XS (32) to XXL (42). You can click the <strong>"Size Chart"</strong> button on any product details page for exact bust, waist, and hip measurements in inches.<br><br>
                            If you find yourself in between two sizes, we generally recommend selecting the larger size for relaxed everyday comfort.
                        </div>
                    </div>
                </div>

                <!-- 5. Order Modification -->
                <div class="accordion-item mb-3 border rounded-3 overflow-hidden shadow-sm">
                    <h2 class="accordion-header" id="headingModification">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseModification" aria-expanded="false" aria-controls="collapseModification">
                            <i class="bi bi-x-octagon me-2 text-dark"></i> Can I modify my order after placing it?
                        </button>
                    </h2>
                    <div id="collapseModification" class="accordion-collapse collapse" aria-labelledby="headingModification" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">
                            Yes! If you have placed an order and wish to modify it, you can do so within <strong>2 hours</strong> of placing your order.<br><br>
                            Simply <strong>call</strong> or <strong>email</strong> our customer service team with your Order ID and we will be happy to help you.
                        </div>
                    </div>
                </div>

                <!-- 6. Coupons -->
                <div class="accordion-item border rounded-3 overflow-hidden shadow-sm">
                    <h2 class="accordion-header" id="headingCoupons">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCoupons" aria-expanded="false" aria-controls="collapseCoupons">
                            <i class="bi bi-tag me-2 text-dark"></i> How do I get promo discount coupons?
                        </button>
                    </h2>
                    <div id="collapseCoupons" class="accordion-collapse collapse" aria-labelledby="headingCoupons" data-bs-parent="#zyraFaqAccordion">
                        <div class="accordion-body text-muted small leading-relaxed">
                            Promo coupons are announced on our <strong>social media pages</strong>.<br><br>
                            Keep an eye on our social handles — new coupon codes are shared once we update them for a limited time.
                        </div>
                    </div>
                </div>

            </div>

            <!-- Still Have Questions Box -->
            <div class="p-4 bg-light rounded-4 text-center mt-5">
                <h5 class="fw-bold mb-2">Still Have Questions?</h5>
                <p class="text-muted small mb-3">Our concierge styling team is available to assist you 6 days a week.</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('contact') }}" class="btn btn-sm btn-zyra-primary">Contact Support</a>
                    <a href="mailto:order@shopwithzyra.in" class="btn btn-sm btn-outline-dark">
                        <i class="bi bi-envelope me-1"></i> Email Us
                    </a>
                </div>
            </div>

        </div>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function openFaqHashSection() {
        const hash = window.location.hash;
        if (!hash) return;
        const targetItem = document.querySelector(hash);
        if (!targetItem) return;
        const collapseEl = targetItem.querySelector('.accordion-collapse');
        if (collapseEl && window.bootstrap && bootstrap.Collapse) {
            bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false }).show();
            setTimeout(function () {
                targetItem.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 180);
        }
    }
    openFaqHashSection();
    window.addEventListener('hashchange', openFaqHashSection);
});
</script>
@endpush

@endsection