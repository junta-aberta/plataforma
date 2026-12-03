<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core;

use App\Core\Content\PhoneNumbers;
use App\Core\Files\ResponsiveImages;
use PHPUnit\Framework\TestCase;

/**
 * The widths served of an image, when it is good for the large use, and the
 * note of what a call costs.
 */
class ImagesAndPhonesTest extends TestCase {

/**
 * Copies only below the width of the original; srcset lists them and the original.
 *
 * @return void
 */
    public function testWidths(): void {
        $this->assertSame([], ResponsiveImages::widthsFor(null));
        $this->assertSame([], ResponsiveImages::widthsFor(300));
        $this->assertSame([320, 640], ResponsiveImages::widthsFor(700));
        $this->assertSame('tenants/1/news/abc-640w.jpg', ResponsiveImages::variantPath('tenants/1/news/abc.jpg', 640));
        $this->assertSame('/tenants/1/news/abc-320w.jpg 320w, /tenants/1/news/abc.jpg 500w', ResponsiveImages::srcset('tenants/1/news/abc.jpg', 500));
        $this->assertSame('', ResponsiveImages::srcset('tenants/1/news/abc.jpg', null));
    }

/**
 * Large: at least 1200 x 675, from 4:3 to 2:1.
 *
 * @return void
 */
    public function testLargeEnough(): void {
        $this->assertTrue(ResponsiveImages::isLargeEnough(1500, 1000));
        $this->assertTrue(ResponsiveImages::isLargeEnough(1200, 675));
        $this->assertFalse(ResponsiveImages::isLargeEnough(800, 450), 'Too small.');
        $this->assertFalse(ResponsiveImages::isLargeEnough(1500, 1500), 'Too tall.');
        $this->assertFalse(ResponsiveImages::isLargeEnough(3000, 1000), 'Too narrow.');
        $this->assertFalse(ResponsiveImages::isLargeEnough(null, null));
        $this->assertNull(ResponsiveImages::largeUseWarning(1500, 1000));
        $this->assertStringContainsString('demasiado alta', (string)ResponsiveImages::largeUseWarning(1500, 1500));
    }

/**
 * The kind of a Portuguese number and one note for a list.
 *
 * @return void
 */
    public function testPhoneNotes(): void {
        $this->assertSame('rede fixa nacional', PhoneNumbers::note('253 000 000'));
        $this->assertSame('rede móvel nacional', PhoneNumbers::note('+351 912 345 678'));
        $this->assertSame('chamada gratuita', PhoneNumbers::note('800 200 200'));
        $this->assertNull(PhoneNumbers::note('808 24 24 24'));
        $this->assertNull(PhoneNumbers::note('112'));
        $this->assertSame(
            'Chamadas para a rede fixa nacional, exceto SNS 24 e Emergência.',
            PhoneNumbers::listNote(['Farmácia' => '253 000 210', 'Bombeiros' => '253 000 220', 'SNS 24' => '808 24 24 24', 'Emergência' => '112'])
        );
        $this->assertNull(PhoneNumbers::listNote(['Emergência' => '112']));
    }

}
