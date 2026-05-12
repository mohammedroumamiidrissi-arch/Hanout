<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $adminPath = config('app.admin_path', 'mgmt-x7k2');
        $sitemap = url('/sitemap.xml');

        $body = <<<TXT
User-agent: *
Allow: /
Disallow: /api/
Disallow: /{$adminPath}/
Disallow: /admin/

Sitemap: {$sitemap}
TXT;

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }

    public function sitemap(): Response
    {
        $home = url('/');

        $urls = [
            [
                'loc' => $home,
                'changefreq' => 'daily',
                'priority' => '1.0',
                'lastmod' => now()->toAtomString(),
            ],
        ];

        Category::has('activeProducts')->get()->each(function (Category $c) use (&$urls, $home) {
            $urls[] = [
                'loc' => $home . '?category=' . urlencode($c->slug),
                'changefreq' => 'daily',
                'priority' => '0.8',
                'lastmod' => $c->updated_at?->toAtomString(),
            ];
        });

        Product::active()
            ->with('category:id,slug')
            ->get(['id', 'category_id', 'updated_at'])
            ->each(function (Product $p) use (&$urls, $home) {
                $urls[] = [
                    'loc' => $home . '?product=' . $p->id,
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                    'lastmod' => $p->updated_at?->toAtomString(),
                ];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            }
            $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
