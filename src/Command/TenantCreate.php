<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Command;

use App\Core\Auth\GlobalAuthorization;
use App\Core\Features\Features;
use App\Core\Tenancy\TenantCreator;
use InvalidArgumentException;
use Nata\Console\Arguments;
use Nata\Console\Command;
use Nata\Console\Io;
use Nata\Console\OptionParser;

/**
 * Creates a tenant (freguesia).
 *
 * Example:
 *   bin/nata tenant_create --slug=vale-exemplo --name="Freguesia de Vale Exemplo" \
 *     --domain=vale-exemplo.localhost --primary-color=#1d5c4a --all-features
 */
class TenantCreate extends App {

/**
 * Description shown in the help.
 *
 * @var string
 */
    protected $_description = 'Cria uma freguesia (tenant) e ativa as features indicadas.';

/**
 * Creates the tenant.
 *
 * @param \Nata\Console\Arguments $args Arguments.
 * @param \Nata\Console\Io $io Input and output.
 * @return int|null Exit code.
 */
    protected function _run(Arguments $args, Io $io): ?int {
        $data = [
            'slug' => $args->getOption('slug'),
            'name' => $args->getOption('name'),
            'domain' => $args->getOption('domain'),
            'concelho' => $args->getOption('concelho'),
            'distrito' => $args->getOption('distrito'),
            'concelho_code' => $args->getOption('concelho-code'),
            'primary_color' => $args->getOption('primary-color'),
            'secondary_color' => $args->getOption('secondary-color'),
            'email' => $args->getOption('email'),
            'phone' => $args->getOption('phone'),
        ];
        $data = array_filter($data, fn ($value) => $value !== null && $value !== '');

        $features = [];
        if ($args->getOption('all-features')) {
            $features = array_keys(Features::available());
        } elseif ($args->getOption('features')) {
            $features = array_values(array_filter(array_map('trim', explode(',', (string)$args->getOption('features')))));
        }

        try {
            $created = TenantCreator::create($data, $features, GlobalAuthorization::forConsole($this));
        } catch (InvalidArgumentException $exception) {
            $io->err($exception->getMessage());

            return Command::CODE_ERROR;
        }

        $tenant = $created['tenant'];
        $io->out(sprintf('Criada: %s (%s), id %d.', $tenant->name, $tenant->domain, $tenant->id));
        $io->out('Features ativas: ' . ($features ? implode(', ', $features) : 'nenhuma'));
        foreach ($created['warnings'] as $warning) {
            $io->warning('Cores: ' . $warning);
        }

        return Command::CODE_SUCCESS;
    }

/**
 * Command options.
 *
 * @param \Nata\Console\OptionParser $optionParser Parser.
 * @return \Nata\Console\OptionParser
 */
    protected function _buildOptionParser(OptionParser $optionParser): OptionParser {
        $optionParser->addOptions([
            'slug' => ['help' => 'Identificador (subdomínio <slug>.<domínio base>).'],
            'name' => ['help' => 'Nome, ex. "Freguesia de Vale Exemplo".'],
            'domain' => ['help' => 'Domínio próprio (ex. junta.exemplo.pt).'],
            'concelho' => ['help' => 'Concelho.'],
            'distrito' => ['help' => 'Distrito.'],
            'concelho-code' => ['help' => 'Código INE do concelho (4 algarismos): os feriados do concelho vêm do Calendas.'],
            'primary-color' => ['help' => 'Cor primária (#rrggbb).'],
            'secondary-color' => ['help' => 'Cor secundária (#rrggbb).'],
            'email' => ['help' => 'Email geral.'],
            'phone' => ['help' => 'Telefone geral.'],
            'features' => ['help' => 'Features a ativar, separadas por vírgulas.'],
            'all-features' => ['help' => 'Ativa todas as features.', 'boolean' => true, 'default' => false],
        ]);

        return $optionParser;
    }

}
