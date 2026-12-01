# Bugs do NataPHP encontrados no Junta Aberta

Bugs do `nataphp/core` ainda por corrigir, com reprodução, para passarem para o `nataphp-bugs.md` do core. Cada um tem um contorno no projeto marcado `CONTORNO-NATAPHP-<n>` e um teste-sentinela que falha quando o core for corrigido.

## NATAPHP-7: `Request::clientIp()` aceita cabeçalhos enviados pelo cliente

**Gravidade:** alta. Qualquer limite por IP (tentativas de login, pedidos) pode ser contornado.

**Versão:** `nataphp/core` 1.1.9, `src/Http/Request.php`, `clientIp()`.

**O problema:** com `$safe = true` (por omissão), o método devolve o `HTTP_CLIENT_IP` quando existe e, a seguir, substitui-o pelo `HTTP_CLIENTADDRESS` quando existe. São os cabeçalhos `Client-IP` e `ClientAddress`, que qualquer cliente pode enviar. O `REMOTE_ADDR` (o endereço que abriu a ligação, o único em que se pode confiar sem proxy) só é usado quando nenhum deles vem no pedido. Um atacante muda o `Client-IP` em cada pedido e cada tentativa conta como um IP novo.

**Reprodução:**

```php
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
$_SERVER['HTTP_CLIENT_IP'] = '198.51.100.1';
$request = (new ReflectionClass(Nata\Http\Request::class))->newInstanceWithoutConstructor();
var_dump($request->clientIp()); // '198.51.100.1': devia ser '203.0.113.9'

$_SERVER['HTTP_CLIENTADDRESS'] = '198.51.100.2';
var_dump($request->clientIp()); // '198.51.100.2'
```

Por HTTP: `curl -H 'Client-IP: 198.51.100.1' https://<host>/...` faz o `clientIp()` devolver `198.51.100.1`.

**Correção proposta para o core:** por omissão, só o `REMOTE_ADDR`. Os cabeçalhos de proxy (`X-Forwarded-For`, `CF-Connecting-IP`, ...) só quando o `REMOTE_ADDR` está numa lista de proxies de confiança configurada (por exemplo `Http.trustedProxies` e `Http.clientIpHeader`). Nunca `Client-IP` nem `ClientAddress`.

**Contorno no Junta Aberta (CONTORNO-NATAPHP-7):** `src/Core/Http/ClientIp.php` (o mesmo `ClientIp` do appontece): `REMOTE_ADDR`, ou o `CF-Connecting-IP` só com `Http.trustCfConnectingIp` e numa ligação que vem dos intervalos da Cloudflare (`Http.cloudflareRanges`). O `ArchitectureTest::testClientIpOnlyThroughService()` impede o uso de `->clientIp()` em `src/` e `Domain/`. Sentinela: `tests/TestCase/Core/Http/ClientIpTest.php`, `testNataClientIpStillTrustsClientHeaders()`.

Os projetos acertev e appontece têm o mesmo problema contornado da mesma forma (`App\Service\Http\ClientIp`).
