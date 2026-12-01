<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tema;

use InvalidArgumentException;

/**
 * Contraste de cores segundo as WCAG 2.x (luminância relativa sRGB).
 */
class Contraste {

/**
 * Normaliza uma cor hexadecimal (#rgb ou #rrggbb) para #rrggbb em minúsculas.
 *
 * @param string $cor Cor.
 * @return string
 * @throws \InvalidArgumentException Cor inválida.
 */
    public static function normalizar(string $cor): string {
        $cor = strtolower(trim($cor));
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $cor, $partes)) {
            return '#' . $partes[1] . $partes[1] . $partes[2] . $partes[2] . $partes[3] . $partes[3];
        }
        if (!preg_match('/^#[0-9a-f]{6}$/', $cor)) {
            throw new InvalidArgumentException(sprintf('Cor inválida: %s', $cor));
        }

        return $cor;
    }

/**
 * Se a cor é um hexadecimal válido.
 *
 * @param string $cor Cor.
 * @return bool
 */
    public static function valida(string $cor): bool {
        return (bool)preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', trim($cor));
    }

/**
 * Luminância relativa (0 = preto, 1 = branco).
 *
 * @param string $cor Cor hexadecimal.
 * @return float
 */
    public static function luminancia(string $cor): float {
        [$vermelho, $verde, $azul] = self::rgb($cor);
        $linear = function (int $canal): float {
            $valor = $canal / 255;

            return $valor <= 0.04045 ? $valor / 12.92 : (($valor + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($vermelho) + 0.7152 * $linear($verde) + 0.0722 * $linear($azul);
    }

/**
 * Razão de contraste entre duas cores (1 a 21).
 *
 * @param string $corA Cor hexadecimal.
 * @param string $corB Cor hexadecimal.
 * @return float
 */
    public static function razao(string $corA, string $corB): float {
        $luminanciaA = self::luminancia($corA);
        $luminanciaB = self::luminancia($corB);

        return (max($luminanciaA, $luminanciaB) + 0.05) / (min($luminanciaA, $luminanciaB) + 0.05);
    }

/**
 * Escurece a cor (misturando com preto) até ter pelo menos $minimo de contraste
 * com $fundo. Devolve a própria cor se já cumprir.
 *
 * @param string $cor Cor a ajustar.
 * @param string $fundo Cor de fundo.
 * @param float $minimo Contraste mínimo.
 * @return string Cor ajustada (#rrggbb).
 */
    public static function escurecerAte(string $cor, string $fundo, float $minimo): string {
        $cor = self::normalizar($cor);
        [$vermelho, $verde, $azul] = self::rgb($cor);
        for ($percentagem = 100; $percentagem >= 0; $percentagem--) {
            $fator = $percentagem / 100;
            $candidata = sprintf('#%02x%02x%02x', (int)round($vermelho * $fator), (int)round($verde * $fator), (int)round($azul * $fator));
            if (self::razao($candidata, $fundo) >= $minimo) {
                return $candidata;
            }
        }

        return '#000000';
    }

/**
 * Componentes RGB (0-255).
 *
 * @param string $cor Cor hexadecimal.
 * @return array{0: int, 1: int, 2: int}
 */
    public static function rgb(string $cor): array {
        $cor = self::normalizar($cor);

        return [hexdec(substr($cor, 1, 2)), hexdec(substr($cor, 3, 2)), hexdec(substr($cor, 5, 2))];
    }

}
