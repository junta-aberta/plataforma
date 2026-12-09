<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tenancy;

use App\Core\Tenancy\SocialLinks;
use PHPUnit\Framework\TestCase;

/**
 * The addresses of the pages on social networks: https, the network's domain
 * (or a subdomain), a profile and not the front page; the stored ones are
 * checked again when read.
 */
class SocialLinksTest extends TestCase {

/**
 * What is accepted and what is refused.
 *
 * @return void
 */
    public function testNormalize(): void {
        $this->assertNull(SocialLinks::normalize('facebook', '  '));
        $this->assertSame('https://www.facebook.com/freguesia', SocialLinks::normalize('facebook', 'www.facebook.com/freguesia'));
        $this->assertSame('https://m.facebook.com/freguesia', SocialLinks::normalize('facebook', 'https://m.facebook.com/freguesia'));
        $this->assertSame('https://www.facebook.com/profile.php?id=100', SocialLinks::normalize('facebook', 'https://www.facebook.com/profile.php?id=100'));
        $this->assertSame('https://whatsapp.com/channel/0029Va', SocialLinks::normalize('whatsapp', 'https://whatsapp.com/channel/0029Va'));

        foreach ([
            ['facebook', 'http://www.facebook.com/freguesia'],
            ['facebook', 'https://facebook.com.example/freguesia'],
            ['facebook', 'https://notfacebook.com/freguesia'],
            ['facebook', 'https://www.facebook.com/'],
            ['facebook', 'https://user@www.facebook.com/freguesia'],
            ['facebook', 'javascript:alert(1)'],
            ['facebook', 'https://www.facebook.com/a b'],
            ['instagram', 'https://www.facebook.com/freguesia'],
            ['mastodon', 'https://mastodon.social/@freguesia'],
        ] as [$network, $address]) {
            $this->assertFalse(SocialLinks::normalize($network, $address), $address);
        }
    }

/**
 * The stored links in the order of the networks, the invalid ones left out.
 *
 * @return void
 */
    public function testLinks(): void {
        $stored = json_encode(['tiktok' => 'https://www.tiktok.com/@freguesia', 'facebook' => 'https://www.facebook.com/freguesia', 'instagram' => 'https://evil.example/x']);

        $this->assertSame([
            ['network' => 'facebook', 'label' => 'Facebook', 'url' => 'https://www.facebook.com/freguesia'],
            ['network' => 'tiktok', 'label' => 'TikTok', 'url' => 'https://www.tiktok.com/@freguesia'],
        ], SocialLinks::links($stored));
        $this->assertSame([], SocialLinks::links(null));
        $this->assertSame([], SocialLinks::links('not json'));
    }

}
