<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Ficheiros\Model\Table;

use App\Core\Tenancy\TenantScopedTable;
use Nata\ORM\Entity;

/**
 * Ficheiros guardados por cada freguesia (anexos, PDFs, fotos, imagens públicas).
 *
 * Tabela de domínio: um ficheiro de outra freguesia nunca é encontrado.
 */
class Ficheiros extends TenantScopedTable {

/**
 * Ficheiro privado com este UUID, no tenant atual.
 *
 * @param string $uuid UUID do ficheiro.
 * @return \Nata\ORM\Entity|null
 */
    public function privadoPorUuid(string $uuid): ?Entity {
        return $this->find()->where(['Ficheiros.uuid' => $uuid, 'Ficheiros.publico' => 0])->first() ?: null;
    }

}
