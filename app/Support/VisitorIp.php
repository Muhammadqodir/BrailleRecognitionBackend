<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * The visitor's own address. The site is behind Cloudflare, so the connection
 * comes from Cloudflare and the visitor is in CF-Connecting-IP. Anyone can
 * send that header straight to the server, so it only counts on a connection
 * that really is from Cloudflare.
 */
class VisitorIp
{
    /** https://www.cloudflare.com/ips/ (checked 2026-12-30) */
    private const CLOUDFLARE = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    public static function of(Request $request): string
    {
        $peer = (string) $request->server('REMOTE_ADDR');
        $named = $request->headers->get('CF-Connecting-IP');

        return $named !== null && filter_var($named, FILTER_VALIDATE_IP) && IpUtils::checkIp($peer, self::CLOUDFLARE)
            ? $named
            : $peer;
    }

    /**
     * The address as we keep it: salted and hashed. An IPv6 home gets a /64
     * and can use any address in it, so those count as one.
     */
    public static function hash(Request $request): string
    {
        $ip = self::of($request);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ip = bin2hex(substr((string) inet_pton($ip), 0, 8));
        }

        return substr(hash_hmac('sha256', 'web-scan-ip:'.$ip, (string) config('app.key')), 0, 40);
    }
}
