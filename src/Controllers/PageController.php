<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class PageController
{
    private const PAGES = [
        'about' => [
            'title'   => 'About GlassCart Furniture',
            'summary' => 'Heirloom craftsmanship, seasoned solid hardwoods, and bespoke contemporary living.',
            'content' => [
                'Our Philosophy' => 'GlassCart Furniture was founded on the belief that home furnishings should balance uncompromised structural integrity with sculptural elegance. We handcraft luxury living room, bedroom, dining, and storage suites from seasoned Pakistani Sheesham, premium teak, and European oak.',
                'The Craftsmanship' => 'Every sofa, bed, and dining table undergoes multi-stage kiln drying, precision mortise-and-tenon joinery, and meticulous hand-finishing with organic waxes and protective matte lacquers designed to withstand generations of daily life.',
                'Sustainability' => 'We source 100% of our hardwoods from certified sustainably managed plantations, using eco-conscious water-based adhesives and zero toxic chemical bleaches.',
            ],
        ],
        'contact' => [
            'title'   => 'Contact & Concierge',
            'summary' => 'Our design consultants are available Monday through Saturday, 10:00 AM – 8:00 PM PKT.',
            'content' => [
                'Inquiries'          => 'Looking for custom dimensions, fabric swatches, or order tracking? Contact our concierge team at support@glasscart.pk or WhatsApp at 0312-0246309.',
                'Trade & Architects' => 'For interior design trade discounts, hospitality projects, and volume orders, email trade@glasscart.pk.',
                'Showroom & Hub'     => 'GlassCart Furniture Experience Hub, Bhalwal, District Sargodha, Punjab, Pakistan.',
            ],
        ],
        'shipping' => [
            'title'   => 'White-Glove Shipping & Delivery',
            'summary' => 'Insured specialized furniture transit with in-room placement across Pakistan.',
            'content' => [
                'Domestic Rates'     => 'Standard delivery is Rs 2,500 for orders under Rs 50,000. Orders totaling Rs 50,000 or more qualify for complimentary white-glove delivery.',
                'Fulfillment Times'  => 'In-stock furniture pieces are scheduled and delivered within 3–7 business days across Lahore, Karachi, Islamabad, and nationwide.',
                'White-Glove Setup'  => 'Our specialized logistics team unpacks, inspects, positions each piece in your designated room, and removes all protective transit packaging.',
            ],
        ],
        'returns' => [
            'title'   => 'Returns & 10-Year Guarantee',
            'summary' => 'Hassle-free 14-day home inspection trial and 10-year craftsmanship guarantee.',
            'content' => [
                'Inspection Window' => 'We offer a 14-day in-home trial. If a piece does not suit your space, notify us within 14 days of delivery for a seamless exchange or return.',
                'How to Initiate'   => 'Contact our concierge with your order number to arrange courier collection directly from your residence.',
                '10-Year Guarantee' => 'Every solid wood piece includes our 10-year structural warranty covering joint integrity, internal frame stability, and timber seasoning.',
            ],
        ],
        'privacy' => [
            'title'   => 'Privacy Policy',
            'summary' => 'Your personal information is kept strictly confidential and never shared.',
            'content' => [
                'Data Collection'  => 'We collect only essential details required to process transactions and coordinate furniture deliveries: name, delivery address, phone number, and email.',
                'Security Storage' => 'Sessions and authentication tokens are encrypted using industry-standard protocols. Payment credentials are handled exclusively by verified payment gateways.',
                'Your Rights'      => 'You may request an export or complete erasure of your profile and order history at any time by contacting support@glasscart.pk.',
            ],
        ],
        'terms' => [
            'title'   => 'Terms of Service',
            'summary' => 'Standard terms governing your purchases on the GlassCart store.',
            'content' => [
                'Account Terms'     => 'You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account.',
                'Product Inventory' => 'All product listings reflect current showroom and workshop availability. In the rare event a piece becomes backordered, we will promptly notify you.',
                'Governing Law'     => 'These terms shall be governed and construed in accordance with the laws of Pakistan, without regard to conflict of law provisions.',
            ],
        ],
    ];

    public function show(Request $request): Response
    {
        $slug = (string)$request->param('slug');
        if (!isset(self::PAGES[$slug])) {
            return Response::html(View::render('pages/404', ['title' => 'Page Not Found']), 404);
        }

        $page = self::PAGES[$slug];
        return Response::html(View::render('pages/static', [
            'title' => "{$page['title']} — GlassCart",
            'slug'  => $slug,
            'page'  => $page,
        ]));
    }
}
