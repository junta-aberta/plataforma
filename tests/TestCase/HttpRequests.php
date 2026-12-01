<?php
/**
 * Junta Aberta: testes
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use App\Application;
use Nata\Http\MiddlewareQueue;
use Nata\Http\Request;
use Nata\Http\Response;
use Nata\Http\Runner;

/**
 * Pedidos HTTP nos testes: a fila de middleware completa e o controlador, sem
 * Apache. Guarda os cookies entre pedidos (como um browser) e, se definida, usa
 * uma sessão em memória (SessaoMemoria).
 *
 * As exceções lançadas antes do middleware de erros (ex. host sem freguesia)
 * chegam ao teste.
 */
trait HttpRequests {

/**
 * Última resposta.
 *
 * @var \Nata\Http\Response|null
 */
    protected ?Response $_response = null;

/**
 * Cookies guardados entre pedidos.
 *
 * @var array<string, string>
 */
    protected array $_cookies = [];

/**
 * Sessão dos pedidos (null: a do core, que não arranca na CLI).
 *
 * @var \TestCase\SessaoMemoria|null
 */
    protected ?SessaoMemoria $_sessaoTeste = null;

/**
 * Faz um pedido GET.
 *
 * @param string $host Host do pedido (decide a freguesia).
 * @param string $caminho Caminho, com query string se houver.
 * @param \Nata\Http\MiddlewareQueue|null $fila Fila de middleware à medida (por omissão, a da aplicação).
 * @return \Nata\Http\Response
 */
    protected function get(string $host, string $caminho, ?MiddlewareQueue $fila = null): Response {
        return $this->_pedido('GET', $host, $caminho, [], $fila);
    }

/**
 * Faz um pedido POST (com o token CSRF do cookie, se não for indicado outro).
 *
 * @param string $host Host do pedido.
 * @param string $caminho Caminho.
 * @param array $dados Dados do formulário.
 * @param bool $comCsrf Se acrescenta o token CSRF do cookie.
 * @return \Nata\Http\Response
 */
    protected function post(string $host, string $caminho, array $dados = [], bool $comCsrf = true): Response {
        if ($comCsrf && !array_key_exists('_csrfToken', $dados) && isset($this->_cookies['csrfToken'])) {
            $dados['_csrfToken'] = $this->_cookies['csrfToken'];
        }

        return $this->_pedido('POST', $host, $caminho, $dados, null);
    }

/**
 * Corpo da última resposta.
 *
 * @return string
 */
    protected function corpo(): string {
        return (string)$this->_response?->body();
    }

/**
 * Cabeçalho Location da última resposta.
 *
 * @return string|null
 */
    protected function destino(): ?string {
        $cabecalhos = (array)$this->_response?->header();

        return $cabecalhos['Location'] ?? null;
    }

/**
 * Faz o pedido.
 *
 * @param string $metodo GET ou POST.
 * @param string $host Host.
 * @param string $caminho Caminho.
 * @param array $dados Dados de POST.
 * @param \Nata\Http\MiddlewareQueue|null $fila Fila à medida.
 * @return \Nata\Http\Response
 */
    protected function _pedido(string $metodo, string $host, string $caminho, array $dados, ?MiddlewareQueue $fila): Response {
        $guardado = [$_SERVER, $_GET, $_POST, $_COOKIE];
        $query = (string)parse_url($caminho, PHP_URL_QUERY);
        $_SERVER['REQUEST_METHOD'] = $metodo;
        $_SERVER['REQUEST_URI'] = $caminho;
        $_SERVER['QUERY_STRING'] = $query;
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['HTTPS'] = 'on';
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['PHP_SELF'] = '/index.php';
        if ($metodo === 'POST') {
            $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
        }
        parse_str($query, $_GET);
        $_POST = $dados;
        $_COOKIE = $this->_cookies;

        try {
            if ($fila === null) {
                $aplicacao = new Application(ROOT . 'config' . DS);
                $fila = $aplicacao->middleware(new MiddlewareQueue());
                $fila->add($aplicacao);
            }
            $pedido = $this->_sessaoTeste === null ? new Request() : new PedidoComSessao($this->_sessaoTeste);
            $resposta = (new Runner())->run($fila, $pedido, new Response());
        } finally {
            [$_SERVER, $_GET, $_POST, $_COOKIE] = $guardado;
        }

        foreach ((array)$resposta->cookie() as $nome => $cookie) {
            $this->_cookies[(string)$nome] = (string)(is_array($cookie) ? ($cookie['value'] ?? '') : $cookie);
        }

        return $this->_response = $resposta;
    }

}
