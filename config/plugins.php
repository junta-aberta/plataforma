<?php
/**
 * Carregamento do núcleo partilhado e dos domínios.
 *
 * - Núcleo (src/Core/*): plugins com namespace App\Core\<Nome>, só para que as
 *   tabelas se resolvam por TableRegistry::get('<Nome>.<Tabela>').
 * - Domínios (Domain/*): cada pasta é um plugin local, namespace Domain\<Nome>,
 *   com modelos, controladores, vistas, rotas e migrações próprios. Extrair um
 *   domínio para um pacote é mover a pasta e trocar o path.
 *
 * @license EUPL-1.2
 */

use Nata\Core\Plugin;

    foreach (['Tenancy', 'Features', 'Audit', 'Ficheiros', 'Auth'] as $nucleo) {
        Plugin::load($nucleo, [
            'path' => APP . 'Core' . DS . $nucleo . DS,
            'namespace' => 'App\\Core\\' . $nucleo,
            'bootstrap' => false,
            'routes' => false,
        ]);
    }

    foreach (glob(ROOT . 'Domain' . DS . '*', GLOB_ONLYDIR) ?: [] as $pastaDominio) {
        $dominio = basename($pastaDominio);
        Plugin::load($dominio, [
            'path' => $pastaDominio . DS,
            'namespace' => 'Domain\\' . $dominio,
            'bootstrap' => is_file($pastaDominio . DS . 'config' . DS . 'bootstrap.inc.php'),
            'routes' => is_file($pastaDominio . DS . 'config' . DS . 'routes.inc.php'),
        ]);
    }
    unset($nucleo, $pastaDominio, $dominio);
