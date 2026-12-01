<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\AutorizacaoGlobal;
use App\Core\Features\Features;
use App\Core\Tenancy\CriacaoTenant;
use App\Core\Tenancy\ExecutorTenant;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * Cria uma freguesia de demonstração a partir de um ficheiro seed.json.
 *
 * Por omissão, seeds/vale-exemplo/seed.json (freguesia fictícia, versionada).
 * Freguesias de demonstração privadas ficam em seeds/private/<nome>/seed.json,
 * fora do git: nada de nomes, brasões ou dados reais no repositório.
 */
class Seed extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Cria uma freguesia de demonstração a partir de um seed.json (por omissão, Vale Exemplo).';

/**
 * Tabela de cada tipo de conteúdo do seed.
 *
 * @var array<string, string>
 */
    private const TABELAS_CONTEUDO = [
        'noticias' => 'Noticias.Noticias',
        'avisos' => 'Avisos.Avisos',
        'eventos' => 'Agenda.Eventos',
        'paginas' => 'Paginas.Paginas',
    ];

/**
 * Cria a freguesia, o brasão, as features e o conteúdo de exemplo.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $ficheiro = (string)($args->getArgument('ficheiro') ?: ROOT . 'seeds' . DS . 'vale-exemplo' . DS . 'seed.json');
        if (!is_file($ficheiro)) {
            $io->err('Ficheiro inexistente: ' . $ficheiro);

            return Command::CODE_ERROR;
        }
        $seed = json_decode((string)file_get_contents($ficheiro), true);
        if (!is_array($seed) || !isset($seed['tenant']['slug'])) {
            $io->err('seed.json inválido: falta tenant.slug.');

            return Command::CODE_ERROR;
        }

        if (TableRegistry::get('Tenancy.Tenants')->exists(['Tenants.slug' => $seed['tenant']['slug']])) {
            $io->out(sprintf('A freguesia "%s" já existe: nada a fazer.', $seed['tenant']['slug']));

            return Command::CODE_SUCCESS;
        }

        $features = ($seed['features'] ?? 'todas') === 'todas' ? array_keys(Features::disponiveis()) : (array)$seed['features'];
        try {
            $criada = CriacaoTenant::criar($seed['tenant'], $features, AutorizacaoGlobal::paraConsola($this));
            $tenant = $criada['tenant'];
            if (!empty($seed['brasao'])) {
                CriacaoTenant::definirBrasao($tenant, dirname($ficheiro) . DS . basename((string)$seed['brasao']));
            }
            $contagens = ExecutorTenant::executar($tenant, fn () => $this->_criarConteudo((array)($seed['conteudo'] ?? [])));
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        } catch (Throwable $throwable) {
            $io->err('Falhou: ' . $throwable->getMessage());

            return Command::CODE_ERROR;
        }

        $io->out(sprintf('Criada: %s (%s), id %d.', $tenant->nome, $tenant->dominio, $tenant->id));
        foreach ($contagens as $tipo => $contagem) {
            $io->out(sprintf('  %s: %d', $tipo, $contagem));
        }
        foreach ($criada['avisos'] as $aviso) {
            $io->warning('Cores: ' . $aviso);
        }

        return Command::CODE_SUCCESS;
    }

/**
 * Cria o conteúdo de exemplo no tenant atual.
 *
 * @param array $conteudo Tipo => lista de registos.
 * @return array<string, int> Registos criados por tipo.
 * @throws \InvalidArgumentException Tipo de conteúdo desconhecido.
 */
    private function _criarConteudo(array $conteudo): array {
        $contagens = [];
        foreach ($conteudo as $tipo => $registos) {
            if (!isset(self::TABELAS_CONTEUDO[$tipo])) {
                throw new InvalidArgumentException(sprintf('Tipo de conteúdo desconhecido no seed: %s', $tipo));
            }
            $tabela = TableRegistry::get(self::TABELAS_CONTEUDO[$tipo]);
            $contagens[$tipo] = 0;
            foreach ((array)$registos as $registo) {
                $tabela->save((array)$registo);
                $contagens[$tipo]++;
            }
        }

        return $contagens;
    }

/**
 * Argumentos do comando.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addArgument('ficheiro', [
            'help' => 'Caminho do seed.json (por omissão seeds/vale-exemplo/seed.json).',
            'required' => false,
        ]);

        return $optionParser;
    }

}
