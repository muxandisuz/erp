<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $forceConfig = config('app.force_https');

        if ($forceConfig === false || $forceConfig === 'false') {
            return $next($request);
        }

        $rawForwardedHost = (string) $request->header('X-Forwarded-Host', '');
        $effectiveHostWithPort = $rawForwardedHost !== ''
            ? trim(explode(',', $rawForwardedHost)[0])
            : $request->getHttpHost();

        $hostOnly = strtolower((string) preg_replace('/:\d+$/', '', $effectiveHostWithPort));

        $isLocalHostOrIp = in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true)
            || filter_var($hostOnly, FILTER_VALIDATE_IP) !== false;

        $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto', ''));
        $cfVisitor = (string) $request->header('CF-Visitor', '');

        $shouldUseHttps = $forceConfig === true
            || $forceConfig === 'true'
            || app()->environment('production')
            || str_starts_with((string) config('app.url'), 'https://')
            || $request->isSecure()
            || str_contains($forwardedProto, 'https')
            || str_contains($cfVisitor, '"https"')
            || ! $isLocalHostOrIp;

        if ($shouldUseHttps) {
            if ($effectiveHostWithPort !== '') {
                URL::forceRootUrl('https://'.$effectiveHostWithPort);
            }
            URL::forceScheme('https');
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
