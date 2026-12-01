<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Tenancy\Model\Entity;

use Nata\ORM\Entity;

/**
 * Uma freguesia (tenant).
 *
 * @property int $id
 * @property string $slug
 * @property string $nome
 * @property string $dominio
 * @property string|null $concelho
 * @property string|null $distrito
 * @property string|null $brasao_path Caminho relativo a public/ (ex. tenants/1/brasao-<uuid>.svg).
 * @property string $cor_primaria #rrggbb
 * @property string $cor_secundaria #rrggbb
 * @property string|null $email
 * @property string|null $telefone
 * @property string|null $morada
 * @property string|array|null $horario JSON: [{"dias": "...", "horas": "..."}]
 * @property bool $ativo
 */
class Tenant extends Entity {

/**
 * Linhas do horário de atendimento.
 *
 * @return array<int, array{dias: string, horas: string}>
 */
    public function linhasHorario(): array {
        $horario = $this->get('horario');
        if (is_string($horario)) {
            $horario = json_decode($horario, true);
        }
        if (!is_array($horario)) {
            return [];
        }

        $linhas = [];
        foreach ($horario as $linha) {
            if (is_array($linha) && isset($linha['dias'], $linha['horas'])) {
                $linhas[] = ['dias' => (string)$linha['dias'], 'horas' => (string)$linha['horas']];
            }
        }

        return $linhas;
    }

}
