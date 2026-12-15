<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Services\Public\ContactPageService;
use App\Services\Seo\SeoService;
use Illuminate\View\View;

/**
 * /kontak: address with map, WhatsApp, phone, email, opening hours, how to visit and buy, FAQ.
 */
class ContactPageController extends Controller
{
    public function __invoke(ContactPageService $contact, SeoService $seo): View
    {
        $page = $contact->page();

        return view('pages.public.contact', [
            ...$page,
            'seo' => $seo->contact($page['faq']),
        ]);
    }
}
