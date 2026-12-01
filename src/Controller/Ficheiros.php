<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Ficheiros\ArmazenamentoFicheiros;
use App\Core\Ficheiros\PoliticaFicheiros;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * Único caminho para os ficheiros privados das freguesias.
 *
 * O ficheiro é procurado na tabela de domínio (só o tenant do pedido) e a
 * política da sua categoria tem de o permitir. Ficheiro inexistente, de outra
 * freguesia ou sem permissão: sempre 404, para não revelar que existe.
 */
class Ficheiros extends App {

/**
 * Envia um ficheiro privado.
 *
 * @param string|null $uuid UUID do ficheiro.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Inexistente, de outra freguesia ou sem permissão.
 */
    public function ver($uuid = null) {
        $uuid = strtolower((string)$uuid);
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid)) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }

        $ficheiro = TableRegistry::get('Ficheiros.Ficheiros')->privadoPorUuid($uuid);
        if ($ficheiro === null || !PoliticaFicheiros::permite($ficheiro, $this->request)) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }

        $caminho = ArmazenamentoFicheiros::caminhoAbsoluto($ficheiro);
        if (!is_file($caminho)) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }

        $this->autoRender = false;
        $this->response->header([
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $this->response->type((string)$ficheiro->mime);
        $this->response->file($caminho, [
            'name' => (string)$ficheiro->nome_original,
            'download' => $ficheiro->mime !== 'application/pdf' && !str_starts_with((string)$ficheiro->mime, 'image/'),
        ]);

        return $this->response;
    }

}
