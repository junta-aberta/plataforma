<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Http;

use Nata\Http\Session;

/**
 * A public form in steps, one page each (the online request of a long
 * service, reporting an issue): the answers of the steps already done wait in
 * the session (a draft per form), so going back or changing a step from the
 * review never loses them; nothing is saved until the last step sends it.
 * The person cannot skip a step (firstMissing()). The progress list is
 * shared/_form_steps.tpl, with items().
 *
 * A draft belongs to an account (or to no account): after a login or a
 * logout, it starts again.
 */
final class FormSteps {

/**
 * Session key of the drafts (the form's key appended).
 *
 * @var string
 */
    private const SESSION_KEY = 'FormSteps';

/**
 * The draft of a form in this session: the answers and the steps done. A
 * draft of another account (or of no account, after a login) is dropped.
 *
 * @param \Nata\Http\Session $session Session.
 * @param string $key Key of the form (e.g. 'services.12', 'issues.report').
 * @param int|null $userId Logged-in account.
 * @return array{user: int|null, data: array<string, string>, done: array<int, string>}
 */
    public static function draft(Session $session, string $key, ?int $userId): array {
        $draft = $session->read(self::_key($key));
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
 * @param string $key Key of the form.
 * @param array $draft Draft (from draft()).
 * @param string $step Step.
 * @param array<string, string> $answers Answers of the step.
 * @return void
 */
    public static function saveStep(Session $session, string $key, array $draft, string $step, array $answers): void {
        $draft['data'] = $answers + $draft['data'];
        $draft['done'] = array_values(array_unique(array_merge($draft['done'], [$step])));
        $session->write(self::_key($key), $draft);
    }

/**
 * Marks a step as not done, so the person goes back to it.
 *
 * @param \Nata\Http\Session $session Session.
 * @param string $key Key of the form.
 * @param array $draft Draft (from draft()).
 * @param string $step Step.
 * @return void
 */
    public static function reopen(Session $session, string $key, array $draft, string $step): void {
        $draft['done'] = array_values(array_diff($draft['done'], [$step]));
        $session->write(self::_key($key), $draft);
    }

/**
 * Forgets the draft (after sending).
 *
 * @param \Nata\Http\Session $session Session.
 * @param string $key Key of the form.
 * @return void
 */
    public static function clear(Session $session, string $key): void {
        $session->delete(self::_key($key));
    }

/**
 * The first step before $step that is not done yet (the person cannot skip
 * one), or null.
 *
 * @param array<string, string> $steps Steps, in order: path => title.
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
 * The steps for the progress list (shared/_form_steps.tpl): title and state
 * (current, done, todo).
 *
 * @param array<string, string> $steps Steps.
 * @param string $current Current step.
 * @param array<int, string> $done Steps done.
 * @return array<int, array{title: string, state: string}>
 */
    public static function items(array $steps, string $current, array $done): array {
        $items = [];
        foreach ($steps as $key => $title) {
            $state = $key === $current ? 'current' : (in_array($key, $done, true) ? 'done' : 'todo');
            $items[] = ['title' => $title, 'state' => $state];
        }

        return $items;
    }

/**
 * Session key of the draft of a form.
 *
 * @param string $key Key of the form.
 * @return string
 */
    private static function _key(string $key): string {
        return self::SESSION_KEY . '.' . str_replace('.', '_', $key);
    }

}
