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

}
