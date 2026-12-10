<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Services\Service;

use Nata\Http\Session;
use Nata\ORM\Entity;

/**
 * The online request of a long service in steps, one page each (/servicos/
 * <slug>/pedir/<step>): the person's data, the questions of the service, the
 * witnesses, and "review and send" with the documents. A short service keeps
 * the single page.
 *
 * The answers of the steps already done wait in the session (a draft per
 * service), so going back or changing a step from the review never loses
 * them; the request is saved only when it is sent. The documents are on the
 * last page, so no file waits between pages.
 */
final class RequestSteps {

/**
 * A service with at least this many questions is asked in steps.
 *
 * @var int
 */
    public const MIN_FIELDS = 6;

    public const CONTACT = 'dados';
    public const QUESTIONS = 'pedido';
    public const WITNESSES = 'testemunhas';
    public const REVIEW = 'rever';

/**
 * Session key of the drafts (service id appended).
 *
 * @var string
 */
    private const SESSION_KEY = 'Services.requestDraft';

/**
 * Steps of the online request of a service, in order: path => title. Empty
 * for a short service (no witnesses, no documents to bring and fewer than
 * MIN_FIELDS questions), which keeps the single page. A step with nothing to
 * ask is left out.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @param array<int, \Nata\ORM\Entity> $fields Fields of the service.
 * @return array<string, string>
 */
    public static function of(Entity $service, array $fields): array {
        $witnesses = (int)$service->witnesses;
        if ($witnesses === 0 && $service->requiredDocumentList() === [] && count($fields) < self::MIN_FIELDS) {
            return [];
        }
        $steps = [self::CONTACT => 'Os seus dados'];
        if ($fields !== []) {
            $steps[self::QUESTIONS] = 'O pedido';
        }
        if ($witnesses > 0) {
            $steps[self::WITNESSES] = $witnesses === 1 ? 'Testemunha' : 'Testemunhas';
        }
        $steps[self::REVIEW] = 'Rever e enviar';

        return $steps;
    }

/**
 * The draft of a service in this session: the answers and the steps done.
 * A draft of another account (or of no account, after a login) is dropped.
 *
 * @param \Nata\Http\Session $session Session.
 * @param \Nata\ORM\Entity $service Service.
 * @param int|null $userId Logged-in account.
 * @return array{user: int|null, data: array<string, string>, done: array<int, string>}
 */
    public static function draft(Session $session, Entity $service, ?int $userId): array {
        $draft = $session->read(self::_key($service));
        if (!is_array($draft) || ($draft['user'] ?? null) !== $userId) {
            return ['user' => $userId, 'data' => [], 'done' => []];
        }

        return [
            'user' => $userId,
            'data' => array_map('strval', (array)($draft['data'] ?? [])),
            'done' => array_values(array_map('strval', (array)($draft['done'] ?? []))),
        ];
    }

/**
 * Saves the answers of a step and marks it done.
 *
 * @param \Nata\Http\Session $session Session.
 * @param \Nata\ORM\Entity $service Service.
 * @param array $draft Draft (from draft()).
 * @param string $step Step.
 * @param array<string, string> $answers Answers of the step.
 * @return void
 */
    public static function saveStep(Session $session, Entity $service, array $draft, string $step, array $answers): void {
        $draft['data'] = $answers + $draft['data'];
        $draft['done'] = array_values(array_unique(array_merge($draft['done'], [$step])));
        $session->write(self::_key($service), $draft);
    }

/**
 * Marks a step as not done, so the person goes back to it.
 *
 * @param \Nata\Http\Session $session Session.
 * @param \Nata\ORM\Entity $service Service.
 * @param array $draft Draft (from draft()).
 * @param string $step Step.
 * @return void
 */
    public static function reopen(Session $session, Entity $service, array $draft, string $step): void {
        $draft['done'] = array_values(array_diff($draft['done'], [$step]));
        $session->write(self::_key($service), $draft);
    }

/**
 * Forgets the draft (after sending the request).
 *
 * @param \Nata\Http\Session $session Session.
 * @param \Nata\ORM\Entity $service Service.
 * @return void
 */
    public static function clear(Session $session, Entity $service): void {
        $session->delete(self::_key($service));
    }

/**
 * The first step before $step that is not done yet (the person cannot skip
 * one), or null.
 *
 * @param array<string, string> $steps Steps (from of()).
 * @param array $draft Draft.
 * @param string $step Step asked for.
 * @return string|null
 */
    public static function firstMissing(array $steps, array $draft, string $step): ?string {
        foreach (array_keys($steps) as $earlier) {
            if ($earlier === $step) {
                return null;
            }
            if (!in_array($earlier, $draft['done'], true)) {
                return $earlier;
            }
        }

        return null;
    }

/**
 * Answers of a step from the form's data, as strings (a date as Y-m-d).
 *
 * @param array $data Data of the form.
 * @param array<int, string> $names Element names of the step.
 * @return array<string, string>
 */
    public static function answers(array $data, array $names): array {
        $answers = [];
        foreach ($names as $name) {
            $answers[$name] = OnlineRequests::normalize('text', $data[$name] ?? '');
        }

        return $answers;
    }

/**
 * Session key of the draft of a service.
 *
 * @param \Nata\ORM\Entity $service Service.
 * @return string
 */
    private static function _key(Entity $service): string {
        return self::SESSION_KEY . '.' . (int)$service->id;
    }

}
