<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase\Core\Tema;

use App\Core\Tema\Contraste;
use App\Core\Tema\CoresTenant;
use PHPUnit\Framework\TestCase;

/**
 * Cores da freguesia com contraste AA garantido.
 */
class CoresTenantTest extends TestCase {

/**
 * Razões de contraste conhecidas.
 *
 * @return void
 */
    public function testRazaoDeContraste(): void {
        $this->assertEqualsWithDelta(21.0, Contraste::razao('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1.0, Contraste::razao('#777777', '#777777'), 0.01);
        $this->assertEqualsWithDelta(4.48, Contraste::razao('#777777', '#ffffff'), 0.01);
    }

/**
 * Cor escura: texto branco por cima, usada sem ajustes, sem avisos.
 *
 * @return void
 */
    public function testCorEscuraSemAjustes(): void {
        $cores = CoresTenant::calcular('#1d5c4a', '#123456');

        $this->assertSame('#1d5c4a', $cores['variaveis']['--tenant-primary']);
        $this->assertSame('#ffffff', $cores['variaveis']['--tenant-primary-contrast']);
        $this->assertSame('#1d5c4a', $cores['variaveis']['--tenant-primary-text']);
        $this->assertSame('#000000', $cores['variaveis']['--tenant-primary-shade']);
        $this->assertSame([], $cores['avisos']);
    }

/**
 * Cor clara: texto neutral-900 por cima; como texto e contorno sobre branco é
 * escurecida, com aviso.
 *
 * @return void
 */
    public function testCorClaraUsaTextoEscuroEEscureceComoTexto(): void {
        $cores = CoresTenant::calcular('#f5c400', '#123456');
        $variaveis = $cores['variaveis'];

        $this->assertSame('#f5c400', $variaveis['--tenant-primary']);
        $this->assertSame(CoresTenant::NEUTRAL_900, $variaveis['--tenant-primary-contrast']);
        $this->assertSame('#ffffff', $variaveis['--tenant-primary-shade']);
        $this->assertGreaterThanOrEqual(4.5, Contraste::razao($variaveis['--tenant-primary-contrast'], $variaveis['--tenant-primary']));
        $this->assertGreaterThanOrEqual(4.5, Contraste::razao($variaveis['--tenant-primary-text'], '#ffffff'));
        $this->assertGreaterThanOrEqual(3.0, Contraste::razao($variaveis['--tenant-primary-ui'], '#ffffff'));
        $this->assertNotSame('#f5c400', $variaveis['--tenant-primary-text']);
        $this->assertCount(2, $cores['avisos']);
    }

/**
 * Tom médio em que nenhum texto chega a 4,5:1: o fundo é escurecido, com aviso.
 *
 * @return void
 */
    public function testTomMedioEscureceOFundo(): void {
        $cores = CoresTenant::calcular('#123456', '#b4632a');
        $variaveis = $cores['variaveis'];

        $this->assertNotSame('#b4632a', $variaveis['--tenant-secondary']);
        $this->assertSame('#ffffff', $variaveis['--tenant-secondary-contrast']);
        $this->assertGreaterThanOrEqual(4.5, Contraste::razao('#ffffff', $variaveis['--tenant-secondary']));
        $this->assertStringContainsString('Nenhum texto', $cores['avisos'][0]);
    }

/**
 * Cor inválida: usa a cor por omissão, com aviso; o CSS nunca leva o valor indicado.
 *
 * @return void
 */
    public function testCorInvalidaNaoChegaAoCss(): void {
        $cores = CoresTenant::calcular('red;}body{display:none', '#123456');

        $this->assertSame(CoresTenant::COR_POR_OMISSAO, $cores['variaveis']['--tenant-primary']);
        $this->assertStringNotContainsString('display', CoresTenant::css($cores['variaveis']));
        $this->assertStringContainsString('não é válida', $cores['avisos'][0]);
    }

/**
 * Todas as combinações de uma amostra de cores cumprem os mínimos AA.
 *
 * @return void
 */
    public function testAmostraCumpreSempreOsMinimos(): void {
        foreach (['#000000', '#ffffff', '#ff0000', '#00ff00', '#0000ff', '#808080', '#b4632a', '#f5c400', '#1d5c4a', '#7a2048', '#55aaff'] as $cor) {
            $variaveis = CoresTenant::calcular($cor, $cor)['variaveis'];
            $this->assertGreaterThanOrEqual(4.5, Contraste::razao($variaveis['--tenant-primary-contrast'], $variaveis['--tenant-primary']), $cor);
            $this->assertGreaterThanOrEqual(4.5, Contraste::razao($variaveis['--tenant-primary-text'], '#ffffff'), $cor);
            $this->assertGreaterThanOrEqual(3.0, Contraste::razao($variaveis['--tenant-primary-ui'], '#ffffff'), $cor);
        }
    }

}
