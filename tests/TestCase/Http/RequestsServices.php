<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

/**
 * Sends the online request of a service as a person would: on its single
 * page, or step by step (Services\Service\RequestSteps) up to the review,
 * which sends it. For the tests whose subject is what happens after.
 */
trait RequestsServices {

/**
 * Asks for a service with these answers (every element name of the form, of
 * any step) and these documents; the last response is the one of the
 * sending (normally a 303).
 *
 * @param string $host Host.
 * @param string $slug Slug of the service.
 * @param array<string, string> $answers Answers.
 * @param array $files Documents, as postMultipart() takes them.
 * @return void
 */
    protected function _sendServiceRequest(string $host, string $slug, array $answers, array $files = []): void {
        $base = '/servicos/' . $slug . '/pedir';
        $this->get($host, $base);
        if ($this->statusCode() === 200) {
            $this->postMultipart($host, $base, ['service_request__main' => $answers], $files);

            return;
        }
        for ($pages = 0; $pages < 5; $pages++) {
            $path = (string)parse_url((string)$this->location(), PHP_URL_PATH);
            $this->assertStringStartsWith($base . '/', $path, $this->body());
            $this->get($host, $path);
            if (str_ends_with($path, '/rever')) {
                $this->postMultipart($host, $path, ['service_request__main' => ['confirm' => '1']], $files);

                return;
            }
            $this->post($host, $path, ['service_request__main' => $answers]);
            $this->assertSame(303, $this->statusCode(), $this->body());
        }
        $this->fail('The request never reached the review.');
    }

}
