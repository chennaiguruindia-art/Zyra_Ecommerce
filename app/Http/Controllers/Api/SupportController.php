<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\Controller;
use App\Models\CustomerActivity;
use App\Models\Query;
use App\Services\ActivityTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    /**
     * Submit customer inquiry / query ticket.
     */
    public function contact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'email' => ['required', 'email', 'max:255'],
            'query_status' => ['nullable', 'string', 'max:100'],
            'query_subject' => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        $query = Query::create([
            'order_id' => $validated['order_id'] ?? null,
            'name' => $validated['name'],
            'phone_number' => $validated['phone_number'],
            'email' => $validated['email'],
            'query_status' => $validated['query_status'] ?? 'General Inquiry',
            'query_subject' => $validated['query_subject'],
            'message' => $validated['message'] ?? null,
            'status' => Query::STATUS_NEW,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Your inquiry has been submitted. Our team will contact you shortly.',
            'query_id' => $query->id,
        ], 201);
    }

    /**
     * Mobile chatbot assistant reply.
     */
    public function chatbot(Request $request): JsonResponse
    {
        return app(ChatBotController::class)->reply($request);
    }

    /**
     * Client shopping analytics beacon.
     */
    public function track(Request $request): JsonResponse
    {
        $action = $request->input('action', CustomerActivity::VIEWED);
        $productId = (int) $request->input('product_id', 0);

        if ($productId > 0) {
            ActivityTracker::track($action, $productId);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Return & Exchange policy structured JSON for mobile/SPA clients.
     */
    public function returnPolicy(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'policy' => $this->returnPolicyData(),
        ]);
    }

    /**
     * FAQ & Return Policy endpoint for mobile/SPA clients.
     */
    public function faq(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'return_policy' => $this->returnPolicyData(),
            'faqs' => [
                [
                    'id' => 'shipping',
                    'question' => 'Where do you ship and is shipping free?',
                    'answer' => 'We ship across India. Shipping is completely free inside Tamil Nadu on all orders.',
                ],
                [
                    'id' => 'returns',
                    'question' => "What is ZYRA's Return and Exchange policy?",
                    'answer' => 'We do not offer cash refunds of any kind. Normal Purchases (without festive sales, offers, or coupons): Return & Exchange applicable within 24-48 hours for size/fit issues, color mismatch, dress tears/defects, or wrong items — continuous open-box (unboxing) video is mandatory. Festive & Offer Purchases: strictly No Return — Exchange is applicable only if the dress arrives torn/damaged or wrong item, with a mandatory continuous open-box proof video.',
                ],
                [
                    'id' => 'cod',
                    'question' => 'Is Cash on Delivery (COD) available?',
                    'answer' => 'Currently, Cash on Delivery (COD) is not available. It will be available very soon.',
                ],
                [
                    'id' => 'sizing',
                    'question' => 'How do I choose the correct size?',
                    'answer' => "Our garments are tailored according to standard Indian women's sizing from XS (32) to XXL (42). Check the Size Chart on any product details page.",
                ],
                [
                    'id' => 'modification',
                    'question' => 'Can I modify my order after placing it?',
                    'answer' => 'Yes, within 2 hours of placing your order by calling +91 98848 75555 or emailing order@shopwithzyra.in.',
                ],
            ],
        ]);
    }

    protected function returnPolicyData(): array
    {
        return [
            'short_version' => 'We do not offer cash refunds of any kind. If you ordered the wrong size or the wrong item, we will exchange it for you — but the money does not come back, by cash, card, UPI or bank transfer.',
            'cash_refunds' => false,
            'request_window_hours' => '24-48 hours of delivery',
            'open_box_video_mandatory' => true,
            'open_box_video_guidelines' => [
                'Start recording before opening the sealed package, clearly showing the outer parcel, intact seal, and shipping label / Order ID.',
                'Record opening the parcel and inspecting the garment (size tag, fit/color issue, wrong dress, or any tear/damage) in one continuous, unedited video without cuts or pauses.',
                'Requests submitted without a complete parcel-opening proof video cannot be approved.',
            ],
            'festive_or_offer_purchases' => [
                'return_applicable' => false,
                'exchange_applicable' => true,
                'eligible_conditions' => [
                    'Dress arrived torn or damaged',
                    'Wrong dress / item received',
                ],
                'proof_required' => 'Continuous unedited open-box (unboxing) proof video from parcel opening.',
            ],
            'normal_purchases' => [
                'return_applicable' => true,
                'exchange_applicable' => true,
                'eligible_reasons' => [
                    'Size / Fit issues',
                    'Color mismatch / issues',
                    'Dress tears / defects',
                    'Wrong item received',
                ],
                'proof_required' => 'Continuous unedited open-box (unboxing) proof video from parcel opening.',
                'garment_condition' => 'Unused, unwashed, unworn, with original tags, packaging, and accessories intact.',
            ],
            'support_email' => 'order@shopwithzyra.in',
            'support_phone' => '+91 98848 75555',
            'url' => url('/faq#returns'),
        ];
    }
}
