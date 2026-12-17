<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Bike;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Crawler-facing endpoints. Both are served by Laravel (there is no static file at
 * public/sitemap.xml or public/robots.txt), so they always reflect live catalogue data
 * and the current domain. The sitemap is cached for an hour to keep crawls cheap.
 */
class SeoController extends Controller
{
    /** XML sitemap: evergreen landing pages + every active bike, part, service and CMS page. */
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap', now()->addHour(), function () {
            $urls = [];

            // [route name, priority, change frequency]
            foreach ([
                ['home', '1.0', 'daily'],
                ['bikes.index', '0.9', 'daily'],
                ['parts.index', '0.9', 'daily'],
                ['service.index', '0.8', 'weekly'],
                ['service.packages', '0.6', 'weekly'],
                ['test-ride.index', '0.6', 'monthly'],
                ['compare.index', '0.4', 'monthly'],
                ['about', '0.5', 'monthly'],
                ['contact', '0.6', 'monthly'],
                ['faq', '0.5', 'monthly'],
                ['terms', '0.2', 'yearly'],
                ['privacy', '0.2', 'yearly'],
            ] as [$name, $priority, $freq]) {
                $urls[] = ['loc' => route($name), 'priority' => $priority, 'changefreq' => $freq];
            }

            foreach (Bike::active()->get(['slug', 'updated_at']) as $bike) {
                $urls[] = ['loc' => route('bikes.show', $bike), 'lastmod' => $bike->updated_at, 'priority' => '0.8', 'changefreq' => 'weekly'];
            }
            foreach (Product::active()->get(['id', 'slug', 'updated_at']) as $product) {
                $urls[] = ['loc' => route('parts.show', $product), 'lastmod' => $product->updated_at, 'priority' => '0.7', 'changefreq' => 'weekly'];
            }
            foreach (Service::active()->get(['id', 'slug', 'updated_at']) as $service) {
                $urls[] = ['loc' => route('service.show', $service), 'lastmod' => $service->updated_at, 'priority' => '0.6', 'changefreq' => 'monthly'];
            }
            // terms/privacy have dedicated canonical routes above — don't list them twice.
            foreach (Page::whereNotIn('slug', ['terms', 'privacy'])->get(['slug', 'updated_at']) as $page) {
                $urls[] = ['loc' => route('pages.show', $page), 'lastmod' => $page->updated_at, 'priority' => '0.4', 'changefreq' => 'monthly'];
            }

            $out = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
            $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($urls as $u) {
                $out .= "  <url>\n";
                $out .= '    <loc>'.e($u['loc'])."</loc>\n";
                if (! empty($u['lastmod'])) {
                    $out .= '    <lastmod>'.$u['lastmod']->toAtomString()."</lastmod>\n";
                }
                $out .= '    <changefreq>'.$u['changefreq']."</changefreq>\n";
                $out .= '    <priority>'.$u['priority']."</priority>\n";
                $out .= "  </url>\n";
            }

            return $out.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** robots.txt — allow crawling, keep private/account areas out, point at the sitemap. */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /addresses',
            'Disallow: /garage',
            'Disallow: /my',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /wishlist',
            'Disallow: /orders',
            'Disallow: /payment',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
