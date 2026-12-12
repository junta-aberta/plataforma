<?php
/**
 * Junta Aberta: tests
 *
 * @license EUPL-1.2
 */

namespace TestCase;

use PHPUnit\Framework\TestCase;
use Services\Model\Entity\Service;
use Services\Service\ServiceTemplates;

/**
 * The text of the ready-made «Licença de canídeo»: no fee value written in
 * it (the values are the junta's, approved by the assembleia de freguesia),
 * every legal rule with its article and número of the Decreto-Lei n.º
 * 82/2019, the categories offered by the question from the fee table, and
 * the questions of one case pointing at answers that exist.
 */
class DogLicenceTemplateTest extends TestCase {

/**
 * The template.
 *
 * @return array
 */
    private function _template(): array {
        $template = ServiceTemplates::all()['dog_licence'] ?? null;
        $this->assertIsArray($template);

        return $template;
    }

/**
 * No value of a fee anywhere: the fee table has the categories without
 * values, and no text of the template has an amount in euros.
 *
 * @return void
 */
    public function testNoFeeValueIsWritten(): void {
        $template = $this->_template();
        $this->assertNull($template['fee']);
        $rows = Service::parseFeeTable((string)$template['fee_table']);
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            $this->assertNull($row['amount'], $row['label']);
        }
        $texts = [$template['description'], $template['required_documents'], $template['exemptions'], $template['summary']];
        foreach ($template['fields'] as $field) {
            $texts[] = (string)($field['description'] ?? '');
            $texts[] = (string)($field['options'] ?? '');
        }
        foreach ($texts as $text) {
            $this->assertDoesNotMatchRegularExpression('/\d\s*(€|euros?\b)|€\s*\d/u', (string)$text);
        }
    }

/**
 * Every legal rule says its article and número: each paragraph of the
 * description, each document, each exemption and each question that states
 * a rule (its description mentions the law).
 *
 * @return void
 */
    public function testEveryLegalRuleCitesArticleAndNumero(): void {
        $template = $this->_template();
        $citation = '/artigo 27\.º, n\.(º|os) \d/u';
        $paragraphs = preg_split('/\n\s*\n/', (string)$template['description']);
        $this->assertGreaterThanOrEqual(5, count($paragraphs));
        foreach ($paragraphs as $paragraph) {
            $this->assertMatchesRegularExpression($citation, $paragraph);
        }
        $this->assertStringContainsString('Decreto-Lei n.º 82/2019', (string)$template['description']);
        foreach (['required_documents', 'exemptions'] as $key) {
            foreach (Service::lines((string)$template[$key]) as $line) {
                $this->assertMatchesRegularExpression($citation, $line, $line);
            }
        }
        foreach ($template['fields'] as $field) {
            $description = (string)($field['description'] ?? '');
            if (preg_match('/lei|SIAC.*\b(n\.º|dias)\b|carta de caçador|isenç/iu', $description)) {
                $this->assertMatchesRegularExpression('/(artigo 27\.º, )?n\.(º|os) \d/u', $description, $field['field_key']);
            }
        }
        $this->assertStringContainsString('Por confirmar: a Lei n.º 12/2022', (string)$template['note']);
        $this->assertStringNotContainsString('12/2022', (string)$template['description']);
    }

/**
 * The category question offers the fee table; each question and document of
 * one case points at an answer the template has.
 *
 * @return void
 */
    public function testCasesPointAtExistingAnswers(): void {
        $template = $this->_template();
        $categories = array_column(Service::parseFeeTable((string)$template['fee_table']), 'label');
        $answers = $categories;
        $types = [];
        foreach ($template['fields'] as $field) {
            $types[$field['field_key']] = $field['type'];
            $answers = array_merge($answers, Service::lines((string)($field['options'] ?? '')));
        }
        $this->assertSame('fee_category', $types['categoria']);
        $this->assertSame('exemption', $types['isencao']);
        foreach ($template['fields'] as $field) {
            if (isset($field['condition_key'])) {
                $this->assertArrayHasKey($field['condition_key'], $types);
                $this->assertContains($field['condition_value'], $answers, $field['field_key']);
            }
        }
        $service = new Service(['required_documents' => $template['required_documents']]);
        foreach ($service->requiredDocuments() as $document) {
            if ($document['when'] !== null) {
                $this->assertContains($document['when'], $answers, $document['text']);
            }
        }
        $this->assertSame(
            ['DIAC, o documento de identificação do cão no SIAC (Decreto-Lei n.º 82/2019, artigo 27.º, n.º 1)', 'Carta de caçador (artigo 27.º, n.º 5)'],
            $service->documentsFor(['Renovação', 'Cão de caça', 'Não peço isenção'])
        );
    }

}
