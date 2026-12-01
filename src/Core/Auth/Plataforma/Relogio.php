<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth\Plataforma;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/**
 * Relógio PSR-20 para o TOTP (o otphp exige um).
 *
 * Por omissão é o relógio do sistema; com um instante fixo serve os testes.
 */
final class Relogio implements ClockInterface {

/**
 * Constrói o relógio.
 *
 * @param int|null $instanteFixo Timestamp fixo, ou null para o relógio do sistema.
 */
    public function __construct(private ?int $instanteFixo = null) {}

/**
 * Instante atual (UTC).
 *
 * @return \DateTimeImmutable
 */
    public function now(): DateTimeImmutable {
        if ($this->instanteFixo === null) {
            return new DateTimeImmutable('now', new DateTimeZone('UTC'));
        }

        return (new DateTimeImmutable('@' . $this->instanteFixo))->setTimezone(new DateTimeZone('UTC'));
    }

}
