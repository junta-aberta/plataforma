<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Http;

use Nata\Core\Configure;

/**
 * The visitor's IP address, for the per-IP login limits and the audit log.
 *
 * CONTORNO-NATAPHP-7: Nata's `Request::clientIp()` trusts the `Client-IP` and
 * `ClientAddress` headers, which any client can send, so the per-IP limit could
 * be bypassed with a different header on each request. Here REMOTE_ADDR (the
 * address that opened the connection) is the visitor. The `CF-Connecting-IP`
 * header replaces it only when the setting allows it (`Http.trustCfConnectingIp`)
 * and the connection really comes from Cloudflare (REMOTE_ADDR inside one of
 * `Http.cloudflareRanges`). Every other proxy header is ignored. The sentinel
 * `ClientIpTest::testNataClientIpStillTrustsClientHeaders()` fails when the core
 * is fixed, so this class can be replaced by the core method.
 */
final class ClientIp {

/**
 * The current request's visitor address.
 *
 * @return string Address ('' when unknown, e.g. in the CLI).
 */
    public static function current(): string {
        return self::resolve(
            (string)env('REMOTE_ADDR'),
            (string)env('HTTP_CF_CONNECTING_IP'),
            (bool)Configure::read('Http.trustCfConnectingIp'),
            (array)Configure::read('Http.cloudflareRanges')
        );
    }

/**
 * Picks the visitor address from the connection and the Cloudflare header.
 *
 * @param string $remoteAddress REMOTE_ADDR.
 * @param string $cloudflareHeader CF-Connecting-IP ('' when absent).
 * @param bool $trustCloudflare Whether the header may be used at all.
 * @param array<int, string> $cloudflareRanges Cloudflare's CIDR ranges (IPv4 and IPv6).
 * @return string The header's address when it is trusted and valid, otherwise REMOTE_ADDR.
 */
    public static function resolve(string $remoteAddress, string $cloudflareHeader, bool $trustCloudflare, array $cloudflareRanges): string {
        $remoteAddress = trim($remoteAddress);
        $cloudflareHeader = trim($cloudflareHeader);
        if (!$trustCloudflare || $cloudflareHeader === '' || filter_var($cloudflareHeader, FILTER_VALIDATE_IP) === false) {
            return $remoteAddress;
        }
        foreach ($cloudflareRanges as $range) {
            if (self::inRange($remoteAddress, (string)$range)) {
                return $cloudflareHeader;
            }
        }

        return $remoteAddress;
    }

/**
 * Whether an address is inside a CIDR range, IPv4 or IPv6.
 *
 * @param string $ipAddress Address.
 * @param string $cidr Range ("173.245.48.0/20", "2400:cb00::/32").
 * @return bool Inside (false for an invalid address or range, or a different family).
 */
    public static function inRange(string $ipAddress, string $cidr): bool {
        $parts = explode('/', $cidr, 2);
        $addressBytes = @inet_pton($ipAddress);
        $networkBytes = @inet_pton($parts[0]);
        if ($addressBytes === false || $networkBytes === false || strlen($addressBytes) !== strlen($networkBytes)) {
            return false;
        }
        $totalBits = strlen($addressBytes) * 8;
        $prefixLength = isset($parts[1]) && ctype_digit($parts[1]) ? (int)$parts[1] : $totalBits;
        if ($prefixLength > $totalBits) {
            return false;
        }

        $fullBytes = intdiv($prefixLength, 8);
        if (substr($addressBytes, 0, $fullBytes) !== substr($networkBytes, 0, $fullBytes)) {
            return false;
        }
        $remainingBits = $prefixLength % 8;
        if ($remainingBits === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($addressBytes[$fullBytes]) & $mask) === (ord($networkBytes[$fullBytes]) & $mask);
    }

}
