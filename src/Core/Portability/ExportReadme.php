<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Portability;

/**
 * The LEIA-ME.md of an export (pt-PT, for whoever opens the ZIP): what it
 * is, how it is organised, each table with its columns and rows, what is left
 * out and why, and how to put it back in another installation. Made from the
 * manifest, so it always matches the file.
 */
final class ExportReadme {

/**
 * Builds the text.
 *
 * @param array<string, mixed> $manifest Manifest of the export (TenantExport::build()).
 * @return string Markdown.
 */
    public static function render(array $manifest): string {
        $tenant = $manifest['freguesia'];
        $lines = [
            '# Exportação dos dados: ' . $tenant['nome'],
            '',
            'Todos os dados da freguesia na Junta Aberta, exportados a ' . $manifest['exportado_em'] . ' (UTC). Os dados são da junta: este ficheiro serve para os guardar, para os ler noutros programas e para continuar noutra instalação da Junta Aberta.',
            '',
            '**Tem dados pessoais** (pedidos, contactos, contas dos fregueses). Guarde-o num lugar seguro e apague-o quando já não for preciso.',
            '',
            '## Organização',
            '',
            '- `manifesto.json`: o formato (`' . $manifest['formato'] . '`, versão ' . $manifest['versao_formato'] . '), as migrações da base de dados da instalação de onde saiu (a versão), cada tabela com as colunas e o número de linhas, e cada ficheiro com o tamanho e o SHA-256, para confirmar que nada se estragou.',
            '- `freguesia.json`: os dados da freguesia (nome, domínio, contactos, cores, horário, redes sociais…).',
            '- `dados/<tabela>.jsonl`: uma tabela por ficheiro, em [JSON Lines](https://jsonlines.org/): um objeto JSON por linha, com o nome de cada coluna. Os números inteiros são números; as colunas JSON são JSON; o resto é texto ou `null`. As datas e horas estão em UTC (`AAAA-MM-DD HH:MM:SS`); as datas sem hora, `AAAA-MM-DD`. Cada linha tem um `id`, e as ligações entre tabelas usam esses números (por exemplo, `news_items.category_id` é o `id` de uma linha de `news_categories`).',
            '- `ficheiros/publico/` e `ficheiros/privado/`: todos os ficheiros (documentos, atas, anexos dos pedidos, fotografias, brasão…), com o mesmo caminho que têm nas tabelas. A tabela `files` diz, para cada um, o nome original, o tipo, o tamanho e a que registo pertence.',
            '',
            'Os ficheiros JSON abrem-se num editor de texto ou numa folha de cálculo (no LibreOffice Calc ou no Excel, «Obter dados» de um ficheiro JSON).',
            '',
            '## Tabelas',
            '',
            '| Tabela | Linhas | Colunas |',
            '| --- | ---: | --- |',
        ];
        foreach ($manifest['tabelas'] as $table => $info) {
            $columns = implode(', ', array_map(fn (array $column) => '`' . $column['nome'] . '`', $info['colunas']));
            $lines[] = '| `' . $table . '` | ' . $info['linhas'] . ' | ' . $columns . ' |';
        }
        $lines[] = '';
        $lines[] = sprintf('Ficheiros: %d.', count($manifest['ficheiros']));
        $lines[] = '';
        $lines[] = '## O que não vem nesta exportação';
        $lines[] = '';
        foreach ($manifest['tabelas_excluidas'] as $table => $reason) {
            $lines[] = '- Tabela `' . $table . '`: ' . $reason;
        }
        foreach ($manifest['colunas_excluidas'] as $table => $columns) {
            foreach ($columns as $column => $reason) {
                $lines[] = '- Coluna `' . $table . '.' . $column . '`: ' . $reason;
            }
        }
        $lines[] = '';
        $lines[] = '## Continuar noutra instalação';
        $lines[] = '';
        $lines[] = 'A Junta Aberta é software livre (EUPL-1.2): qualquer entidade pode instalá-la e alojar o site da junta. Numa instalação nova, com a mesma versão (as mesmas migrações do `manifesto.json`), quem a gere corre:';
        $lines[] = '';
        $lines[] = '    php bin/nata.php tenant_import --file=<este ficheiro>.zip [--domain=<novo domínio>]';
        $lines[] = '';
        $lines[] = 'A freguesia fica igual, com os mesmos números (pedidos, atestados, ocorrências) e os mesmos endereços dos conteúdos. As contas entram sem palavra-passe: cada pessoa define uma nova em «Criar conta ou recuperar o acesso», na página de entrada, ou quem gere a instalação envia-lhe um link com `php bin/nata.php user_password_link`. A página do Facebook liga-se de novo na gestão.';
        $lines[] = '';

        return implode("\n", $lines);
    }

}
