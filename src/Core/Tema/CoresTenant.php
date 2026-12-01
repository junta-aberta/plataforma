<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tema;

/**
 * Variáveis CSS das cores de uma freguesia, com contraste AA garantido.
 *
 * Para cada cor (primary, secondary):
 *  --tenant-<cor>           fundo de botões e faixas; escurecida se nenhum texto
 *                           (branco ou neutral-900) atingir 4,5:1 sobre ela;
 *  --tenant-<cor>-contrast  texto sobre a cor: branco ou neutral-900 (≥ 4,5:1);
 *  --tenant-<cor>-text      a cor como texto ou link sobre branco (≥ 4,5:1);
 *  --tenant-<cor>-ui        contornos, ícones e indicadores sobre branco (≥ 3:1);
 *  --tenant-<cor>-shade     preto ou branco, para os tons de hover/ativo (color-mix
 *                           no CSS): afasta a cor do texto, nunca reduz o contraste.
 *
 * Cada ajuste gera um aviso para o back-office.
 */
class CoresTenant {

/**
 * Branco.
 *
 * @var string
 */
    public const BRANCO = '#ffffff';

/**
 * neutral-900 do Ágora (texto escuro).
 *
 * @var string
 */
    public const NEUTRAL_900 = '#2b363c';

/**
 * Cor usada quando a da freguesia é inválida.
 *
 * @var string
 */
    public const COR_POR_OMISSAO = '#2b363c';

/**
 * Contraste mínimo para texto (AA, texto normal).
 *
 * @var float
 */
    public const MINIMO_TEXTO = 4.5;

/**
 * Contraste mínimo para componentes gráficos (AA, 1.4.11).
 *
 * @var float
 */
    public const MINIMO_UI = 3.0;

/**
 * Calcula as variáveis e os avisos das duas cores da freguesia.
 *
 * @param string|null $primaria Cor primária (#rrggbb).
 * @param string|null $secundaria Cor secundária (#rrggbb).
 * @return array{variaveis: array<string, string>, avisos: array<int, string>}
 */
    public static function calcular(?string $primaria, ?string $secundaria): array {
        $variaveis = [];
        $avisos = [];
        foreach (['primary' => [$primaria, 'primária'], 'secondary' => [$secundaria, 'secundária']] as $nome => [$cor, $rotulo]) {
            [$variaveisDaCor, $avisosDaCor] = self::_calcularCor((string)$cor, $rotulo);
            foreach ($variaveisDaCor as $sufixo => $valor) {
                $variaveis['--tenant-' . $nome . $sufixo] = $valor;
            }
            array_push($avisos, ...$avisosDaCor);
        }

        return ['variaveis' => $variaveis, 'avisos' => $avisos];
    }

/**
 * Bloco CSS :root com as variáveis (os valores são sempre #rrggbb validados).
 *
 * @param array<string, string> $variaveis Variáveis de calcular().
 * @return string
 */
    public static function css(array $variaveis): string {
        $declaracoes = [];
        foreach ($variaveis as $nome => $valor) {
            $declaracoes[] = $nome . ':' . $valor;
        }

        return ':root{' . implode(';', $declaracoes) . '}';
    }

/**
 * Variáveis e avisos de uma cor.
 *
 * @param string $cor Cor indicada.
 * @param string $rotulo Nome da cor nos avisos (primária, secundária).
 * @return array{0: array<string, string>, 1: array<int, string>}
 */
    private static function _calcularCor(string $cor, string $rotulo): array {
        $avisos = [];
        if (!Contraste::valida($cor)) {
            $avisos[] = sprintf('A cor %s "%s" não é válida: foi usada %s.', $rotulo, $cor, self::COR_POR_OMISSAO);
            $cor = self::COR_POR_OMISSAO;
        }
        $cor = Contraste::normalizar($cor);

        // Texto sobre a cor: branco ou neutral-900, o que tiver mais contraste.
        $fundo = $cor;
        $contrasteBranco = Contraste::razao(self::BRANCO, $fundo);
        $contrasteEscuro = Contraste::razao(self::NEUTRAL_900, $fundo);
        $textoSobre = $contrasteBranco >= $contrasteEscuro ? self::BRANCO : self::NEUTRAL_900;
        if (max($contrasteBranco, $contrasteEscuro) < self::MINIMO_TEXTO) {
            $fundo = Contraste::escurecerAte($cor, self::BRANCO, self::MINIMO_TEXTO);
            $textoSobre = self::BRANCO;
            $avisos[] = sprintf(
                'Nenhum texto (branco ou escuro) tem contraste suficiente sobre a cor %s %s: nos fundos com texto é usada %s.',
                $rotulo,
                $cor,
                $fundo
            );
        }

        // A cor como texto ou link sobre branco.
        $comoTexto = Contraste::escurecerAte($cor, self::BRANCO, self::MINIMO_TEXTO);
        if ($comoTexto !== $cor) {
            $avisos[] = sprintf('A cor %s %s tem pouco contraste como texto sobre branco: nos textos e links é usada %s.', $rotulo, $cor, $comoTexto);
        }

        // Contornos, ícones e indicadores sobre branco.
        $comoUi = Contraste::escurecerAte($cor, self::BRANCO, self::MINIMO_UI);
        if ($comoUi !== $cor) {
            $avisos[] = sprintf('A cor %s %s tem pouco contraste em contornos e ícones sobre branco: é usada %s.', $rotulo, $cor, $comoUi);
        }

        $variaveis = [
            '' => $fundo,
            '-contrast' => $textoSobre,
            '-text' => $comoTexto,
            '-ui' => $comoUi,
            '-shade' => $textoSobre === self::BRANCO ? '#000000' : self::BRANCO,
        ];

        return [$variaveis, $avisos];
    }

}
