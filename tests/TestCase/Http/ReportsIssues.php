<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace TestCase\Http;

/**
 * Reports an issue as a person would, step by step
 * (Issues\Service\ReportSteps): the place, the problem, the contacts (only
 * without an account) and the review, which sends it.
 */
trait ReportsIssues {

/**
 * Fills the steps before the review with these fields (every element name of
 * the form, of any step) and opens the review page.
 *
 * @param string $host Host.
 * @param array<string, string> $fields Fields of the report.
 * @return void
 */
    protected function _fillIssueSteps(string $host, array $fields): void {
        $path = '/ocorrencias/nova';
        for ($pages = 0; $pages < 4; $pages++) {
            $this->get($host, $path);
            $this->assertSame(200, $this->statusCode(), $path);
            if ($path === '/ocorrencias/nova/rever') {
                return;
            }
            $this->post($host, $path, ['issue__report' => $fields]);
            $this->assertSame(303, $this->statusCode(), $this->body());
            $path = (string)parse_url((string)$this->location(), PHP_URL_PATH);
            $this->assertStringStartsWith('/ocorrencias/nova/', $path);
        }
        $this->fail('The report never reached the review.');
    }

/**
 * Reports an issue with these fields and photos; the last response is the
 * one of the sending (normally a 303).
 *
 * @param string $host Host.
 * @param array<string, string> $fields Fields of the report.
 * @param array $files Photos, as postMultipart() takes them.
 * @return void
 */
    protected function _sendIssue(string $host, array $fields, array $files = []): void {
        $this->_fillIssueSteps($host, $fields);
        $this->postMultipart($host, '/ocorrencias/nova/rever', ['issue__report' => ['confirm' => '1']], $files);
    }

}
