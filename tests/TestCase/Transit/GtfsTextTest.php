<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Transit;

use PHPUnit\Framework\TestCase;
use Transit\Service\GtfsText;

/**
 * The names of a feed in capitals become the usual form; the others stay.
 */
class GtfsTextTest extends TestCase {

/**
 * Small words, abbreviations, acronyms, numbers, roman numerals, brackets,
 * " - " and "via"; a name with small letters is never changed.
 *
 * @return void
 */
    public function testTidy(): void {
        $this->assertSame('Central de Camionagem (Alameda)', GtfsText::tidy('CENTRAL DE CAMIONAGEM (ALAMEDA)'));
        $this->assertSame('Taipas (Esc. Sec.) Oeste - Joane (Esc. Sec.)', GtfsText::tidy('TAIPAS (ESC. SEC.) OESTE - JOANE (ESC. SEC.)'));
        $this->assertSame('Linha Cidade (via Toural e EB23 João Meira)', GtfsText::tidy('LINHA CIDADE (VIA TOURAL E EB23 JOÃO MEIRA)'));
        $this->assertSame('Serzedelo - Lordelo (Est.) (via ZI Agras)', GtfsText::tidy('SERZEDELO  -  LORDELO (EST.) (VIA ZI AGRAS)'));
        $this->assertSame('Capela de N. Sra. da Luz', GtfsText::tidy('CAPELA DE N. SRA. DA LUZ'));
        $this->assertSame('D. João IV', GtfsText::tidy('D. JOÃO IV'));
        $this->assertSame('Via Católica', GtfsText::tidy('VIA CATÓLICA'), 'The first word keeps its capital.');
        $this->assertSame('Herdade-Paredes', GtfsText::tidy('HERDADE-PAREDES'));
        $this->assertSame('Rua de São João, n.º 3', GtfsText::tidy('Rua de São João, n.º 3'), 'Already written with small letters.');
        $this->assertSame('EB1', GtfsText::tidy('EB1'));
        $this->assertSame('', GtfsText::tidy('  '));
    }

/**
 * The accents a feed left out: whole words only, a word in small letters
 * too; a word not in the list stays.
 *
 * @return void
 */
    public function testAccents(): void {
        $words = require dirname(__DIR__, 3) . '/plugins/Transit/config/accents.php';
        $this->assertSame('Porto Campanhã', GtfsText::accents('Porto Campanha', $words));
        $this->assertSame('Guimarães', GtfsText::accents('Guimaraes', $words));
        $this->assertSame('Vila Nova de Famalicão', GtfsText::accents('Vila Nova de Famalicao', $words));
        $this->assertSame('Porto São Bento', GtfsText::accents('Porto Sao Bento', $words));
        $this->assertSame('Vila Franca de Xira', GtfsText::accents('Vila Franca de Xira', $words), 'Franca has no accent.');
        $this->assertSame('Linha de guimarães', GtfsText::accents('Linha de guimaraes', $words), 'A word in small letters.');
        $this->assertSame('Saoirse', GtfsText::accents('Saoirse', $words), 'Only whole words.');
        $this->assertSame('Porto Campanha', GtfsText::accents('Porto Campanha', []));
    }

}
