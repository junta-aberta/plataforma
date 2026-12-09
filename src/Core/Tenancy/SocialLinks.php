<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy;

/**
 * The pages of a freguesia on social networks (tenants.social_links): a fixed
 * list of networks, each address checked against the network's domain (a
 * "Facebook" link always leads to Facebook), https only. Shown in the footer
 * and on the contact page with the logo and the name of the network
 * (shared/_social_links.tpl), and as sameAs in the junta's JSON-LD. Only
 * links: no widgets, scripts or cookies of the networks.
 */
class SocialLinks {

/**
 * Network key => name and the domains its addresses may have (the domain
 * itself or a subdomain of it).
 *
 * @var array<string, array{label: string, domains: array<int, string>, example: string}>
 */
    public const NETWORKS = [
        'facebook' => ['label' => 'Facebook', 'domains' => ['facebook.com', 'fb.com'], 'example' => 'https://www.facebook.com/…'],
        'instagram' => ['label' => 'Instagram', 'domains' => ['instagram.com'], 'example' => 'https://www.instagram.com/…'],
        'youtube' => ['label' => 'YouTube', 'domains' => ['youtube.com'], 'example' => 'https://www.youtube.com/@…'],
        'whatsapp' => ['label' => 'WhatsApp', 'domains' => ['whatsapp.com'], 'example' => 'https://whatsapp.com/channel/…'],
        'tiktok' => ['label' => 'TikTok', 'domains' => ['tiktok.com'], 'example' => 'https://www.tiktok.com/@…'],
    ];

/**
 * An address typed in the form, normalized: null when empty, false when it
 * is not an https address of the network (a missing "https://" is added).
 *
 * @param string $network Key of NETWORKS.
 * @param string $address Address typed.
 * @return string|false|null
 */
    public static function normalize(string $network, string $address): string|false|null {
        $address = trim($address);
        if ($address === '') {
            return null;
        }
        if (!isset(self::NETWORKS[$network]) || mb_strlen($address) > 255 || preg_match('/\s/', $address)) {
            return false;
        }
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $address)) {
            $address = 'https://' . $address;
        }
        $parts = parse_url($address);
        if ($parts === false || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        foreach (self::NETWORKS[$network]['domains'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                // A profile, not the front page of the network.
                return trim((string)($parts['path'] ?? ''), '/') !== '' || isset($parts['query']) ? $address : false;
            }
        }

        return false;
    }

/**
 * The links of a freguesia, in the order of NETWORKS, only the valid ones
 * (a stored value is checked again: the list of domains may have changed).
 *
 * @param string|array|null $stored tenants.social_links (JSON or decoded).
 * @return array<int, array{network: string, label: string, url: string}>
 */
    public static function links(string|array|null $stored): array {
        $values = is_string($stored) ? json_decode($stored, true) : $stored;
        if (!is_array($values)) {
            return [];
        }
        $links = [];
        foreach (self::NETWORKS as $network => $info) {
            $url = is_string($values[$network] ?? null) ? self::normalize($network, $values[$network]) : null;
            if (is_string($url)) {
                $links[] = ['network' => $network, 'label' => $info['label'], 'url' => $url];
            }
        }

        return $links;
    }

/**
 * The addresses by network (the form's values).
 *
 * @param string|array|null $stored tenants.social_links.
 * @return array<string, string>
 */
    public static function values(string|array|null $stored): array {
        $values = [];
        foreach (self::links($stored) as $link) {
            $values[$link['network']] = $link['url'];
        }

        return $values;
    }

}
