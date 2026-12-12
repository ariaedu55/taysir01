<?php

declare(strict_types=1);

namespace App\Controllers;

final class SeoController
{
    public static function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        echo "User-agent: *\n";
        echo "Sitemap: " . absolute_url('/sitemap.xml') . "\n";
    }

    /** @param list<string> $paths */
    public static function sitemap(array $paths, bool $complete): void
    {
        if (!$complete) {
            http_response_code(503);
            header('Retry-After: 300');
            return;
        }

        $paths = array_unique($paths);
        sort($paths, SORT_STRING);
        header('Content-Type: application/xml; charset=UTF-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($paths as $path) {
            $encodedPath = implode('/', array_map('rawurlencode', explode('/', $path)));
            $location = htmlspecialchars(absolute_url($encodedPath), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            echo "  <url><loc>{$location}</loc></url>\n";
        }
        echo "</urlset>\n";
    }
}
