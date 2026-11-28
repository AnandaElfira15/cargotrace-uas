<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** Public pages: landing, sitemap and robots (kept as a controller so `route:cache` works). */
class PublicController extends Controller
{
    public function home()
    {
        return auth()->check() ? redirect()->route('dashboard') : view('landing');
    }

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ([url('/'), route('login'), route('register')] as $u) {
            $xml .= '<url><loc>'.e($u).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $txt = "User-agent: *\nAllow: /\nDisallow: /dashboard\nDisallow: /shipments\nDisallow: /api/\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($txt, 200, ['Content-Type' => 'text/plain']);
    }
}
