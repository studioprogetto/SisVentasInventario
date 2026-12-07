<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

final class LimitCloudflarePublicRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->headers->has('CF-Ray')) {
            $path = trim($request->path(), '/');
            $host = strtolower($request->getHost());
            $forwardedHost = strtolower(trim(explode(',', (string) $request->header('X-Forwarded-Host', ''))[0]));
            $configuredHost = strtolower((string) parse_url((string) config('business.ticket_public_url'), PHP_URL_HOST));
            $allowedHost = static fn (string $value): bool => (bool) preg_match('/^[a-z0-9.-]+$/', $value)
                && ((bool) preg_match('/\.trycloudflare\.com$/', $value)
                    || ($configuredHost !== '' && hash_equals($configuredHost, $value)));
            if (! $allowedHost($host) && $allowedHost($forwardedHost)) {
                $host = $forwardedHost;
            }
            if (! $allowedHost($host)) {
                abort(404);
            }
            $allowed = str_starts_with($path, 'ticket/')
                || str_starts_with($path, 'pantalla-cliente/')
                || str_starts_with($path, 'css/')
                || str_starts_with($path, 'js/')
                || in_array($path, ['brand/logo', 'favicon.ico', 'robots.txt'], true);

            if (! $allowed) {
                abort(404);
            }

            URL::forceRootUrl('https://'.$host);
            URL::forceScheme('https');
        }

        return $next($request);
    }
}
