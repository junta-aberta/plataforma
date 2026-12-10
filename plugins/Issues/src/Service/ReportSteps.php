<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Issues\Service;

/**
 * Reporting an issue in steps, one page each (App\Core\Http\FormSteps):
 * where it is (the map, the address), what is wrong, the person's contact
 * (not for a logged-in account: the account says it) and "review and send",
 * with the photos (no file waits between pages). The first step is
 * /ocorrencias/nova, so the links to the form never change; the others are
 * /ocorrencias/nova/<step>.
 */
final class ReportSteps {

    public const PLACE = 'onde';
    public const PROBLEM = 'problema';
    public const CONTACT = 'contacto';
    public const REVIEW = 'rever';

/**
 * Key of the draft in the session (App\Core\Http\FormSteps).
 *
 * @var string
 */
    public const DRAFT = 'issues.report';

/**
 * Path of the form.
 *
 * @var string
 */
    public const PATH = '/ocorrencias/nova';

/**
 * Elements of the form of each step whose answers wait in the draft.
 *
 * @var array<string, array<int, string>>
 */
    public const ELEMENTS = [
        self::PLACE => ['address', 'landmark', 'latitude', 'longitude', 'location_accuracy'],
        self::PROBLEM => ['category', 'description'],
        self::CONTACT => ['reporter_name', 'reporter_email'],
    ];

/**
 * The steps, in order: path => title. Without the contact for a logged-in
 * account.
 *
 * @param bool $withContact Whether to ask for the contact.
 * @return array<string, string>
 */
    public static function steps(bool $withContact): array {
        $steps = [self::PLACE => 'Onde é?', self::PROBLEM => 'O que se passa?'];
        if ($withContact) {
            $steps[self::CONTACT] = 'Os seus contactos';
        }
        $steps[self::REVIEW] = 'Rever e enviar';

        return $steps;
    }

/**
 * Address of a step.
 *
 * @param string $step Step.
 * @param bool $toReview Whether the person came from the review (and goes back to it).
 * @return string
 */
    public static function url(string $step, bool $toReview = false): string {
        return ($step === self::PLACE ? self::PATH : self::PATH . '/' . $step) . ($toReview ? '?rever=1' : '');
    }

/**
 * The answers of a step from the form's data, as trimmed strings.
 *
 * @param string $step Step.
 * @param array $data Data of the form.
 * @return array<string, string>
 */
    public static function answers(string $step, array $data): array {
        $answers = [];
        foreach (self::ELEMENTS[$step] ?? [] as $name) {
            $answers[$name] = trim((string)($data[$name] ?? ''));
        }

        return $answers;
    }

}
