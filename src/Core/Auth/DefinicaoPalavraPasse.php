<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Auth;

use App\Core\Audit\RegistoAuditoria;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\I18n\Time;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;

/**
 * Definição da palavra-passe por um link de uso único.
 *
 * As contas são criadas sem palavra-passe; quem a define é o titular, por um link
 * com validade (Login.validadeTokenSegundos). Só o hash SHA-256 do token fica
 * guardado. Definir a palavra-passe invalida os outros links da conta.
 */
class DefinicaoPalavraPasse {

/**
 * Tipo de token.
 *
 * @var string
 */
    public const TIPO = 'definir_palavra_passe';

/**
 * Cria um link para o utilizador definir a palavra-passe (freguesia atual).
 *
 * @param int $utilizadorId Utilizador.
 * @param \App\Core\Auth\Ator $ator Quem pede o link.
 * @return string Token em claro (só existe aqui: vai no link).
 */
    public static function criarToken(int $utilizadorId, Ator $ator): string {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        TableRegistry::get('Auth.TokensConta')->save([
            'utilizador_id' => $utilizadorId,
            'tipo' => self::TIPO,
            'token_hash' => hash('sha256', $token),
            'expira_em' => gmdate('Y-m-d H:i:s', time() + (int)Configure::read('Login.validadeTokenSegundos')),
        ]);
        RegistoAuditoria::evento('auth.link_palavra_passe_criado', $ator, TenantContext::id(), 'Link para definir a palavra-passe', [
            'utilizador_id' => $utilizadorId,
        ]);

        return $token;
    }

/**
 * Conta do token, se for válido (existe, desta freguesia, não usado, não expirado).
 *
 * @param string $token Token do link.
 * @return \Nata\ORM\Entity|null Utilizador.
 */
    public static function utilizadorDoToken(string $token): ?Entity {
        $registo = self::_tokenValido($token);

        return $registo === null ? null : TableRegistry::get('Auth.Utilizadores')->ativoPorId((int)$registo->utilizador_id);
    }

/**
 * Define a palavra-passe com o token.
 *
 * @param string $token Token do link.
 * @param string $palavraPasse Nova palavra-passe.
 * @param string $ip IP do pedido.
 * @return string|null Mensagem de erro, ou null se ficou definida.
 */
    public static function definir(string $token, string $palavraPasse, string $ip): ?string {
        $registo = self::_tokenValido($token);
        $utilizador = $registo === null ? null : TableRegistry::get('Auth.Utilizadores')->ativoPorId((int)$registo->utilizador_id);
        if ($utilizador === null) {
            return 'Este link já não é válido. Peça um novo à junta.';
        }

        $erro = PoliticaPalavraPasse::erro($palavraPasse, (string)$utilizador->email);
        if ($erro !== null) {
            return $erro;
        }

        $agora = (new Time())->timezone('UTC')->format('Y-m-d H:i:s');
        TableRegistry::get('Auth.Utilizadores')->updateAll([
            'password_hash' => password_hash($palavraPasse, PASSWORD_DEFAULT),
            'password_alterada_em' => $agora,
        ], ['id' => $utilizador->id]);
        TableRegistry::get('Auth.TokensConta')->updateAll(['usado_em' => $agora], [
            'utilizador_id' => $utilizador->id,
            'tipo' => self::TIPO,
            'usado_em IS' => null,
        ]);
        RegistoAuditoria::evento('auth.palavra_passe_definida', Ator::utilizador($utilizador), TenantContext::id(), 'Palavra-passe definida', [], $ip);

        return null;
    }

/**
 * Registo do token, se for válido.
 *
 * @param string $token Token do link.
 * @return \Nata\ORM\Entity|null
 */
    private static function _tokenValido(string $token): ?Entity {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }

        return TableRegistry::get('Auth.TokensConta')->find()->where([
            'TokensConta.token_hash' => hash('sha256', $token),
            'TokensConta.tipo' => self::TIPO,
            'TokensConta.usado_em IS' => null,
            'TokensConta.expira_em >' => gmdate('Y-m-d H:i:s'),
        ])->first() ?: null;
    }

}
