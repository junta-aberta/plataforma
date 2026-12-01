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
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;

/**
 * Cria uma freguesia (tenant).
 *
 * Exemplo:
 *   bin/nata tenant_criar --slug=vale-exemplo --nome="Freguesia de Vale Exemplo" \
 *     --dominio=vale-exemplo.localhost --cor-primaria=#1d5c4a --todas-features
 */
class TenantCriar extends App {

/**
 * Descrição na ajuda.
 *
 * @var string
 */
    protected $_description = 'Cria uma freguesia (tenant) e ativa as features indicadas.';

/**
 * Cria a freguesia.
 *
 * @param \Nata\Console\Arguments $args Argumentos.
 * @param \Nata\Console\Io $io Entrada e saída.
 * @return int|null Código de saída.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $dados = [
            'slug' => $args->getOption('slug'),
            'nome' => $args->getOption('nome'),
            'dominio' => $args->getOption('dominio'),
            'concelho' => $args->getOption('concelho'),
            'distrito' => $args->getOption('distrito'),
            'cor_primaria' => $args->getOption('cor-primaria'),
            'cor_secundaria' => $args->getOption('cor-secundaria'),
            'email' => $args->getOption('email'),
            'telefone' => $args->getOption('telefone'),
        ];
        $dados = array_filter($dados, fn ($valor) => $valor !== null && $valor !== '');

        $features = [];
        if ($args->getOption('todas-features')) {
            $features = array_keys(Features::disponiveis());
        } elseif ($args->getOption('features')) {
            $features = array_values(array_filter(array_map('trim', explode(',', (string)$args->getOption('features')))));
        }

        try {
            $criada = CriacaoTenant::criar($dados, $features, AutorizacaoGlobal::paraConsola($this));
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        $tenant = $criada['tenant'];
        $io->out(sprintf('Criada: %s (%s), id %d.', $tenant->nome, $tenant->dominio, $tenant->id));
        $io->out('Features ativas: ' . ($features ? implode(', ', $features) : 'nenhuma'));
        foreach ($criada['avisos'] as $aviso) {
            $io->warning('Cores: ' . $aviso);
        }

        return Command::CODE_SUCCESS;
    }

/**
 * Opções do comando.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'slug' => ['help' => 'Identificador (subdomínio <slug>.<domínio base>).'],
            'nome' => ['help' => 'Nome, ex. "Freguesia de Vale Exemplo".'],
            'dominio' => ['help' => 'Domínio próprio (ex. junta.exemplo.pt).'],
            'concelho' => ['help' => 'Concelho.'],
            'distrito' => ['help' => 'Distrito.'],
            'cor-primaria' => ['help' => 'Cor primária (#rrggbb).'],
            'cor-secundaria' => ['help' => 'Cor secundária (#rrggbb).'],
            'email' => ['help' => 'Email geral.'],
            'telefone' => ['help' => 'Telefone geral.'],
            'features' => ['help' => 'Features a ativar, separadas por vírgulas.'],
            'todas-features' => ['help' => 'Ativa todas as features.', 'boolean' => true, 'default' => false],
        ]);

        return $optionParser;
    }

}
