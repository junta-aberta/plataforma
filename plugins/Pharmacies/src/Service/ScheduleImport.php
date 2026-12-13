<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace Pharmacies\Service;

use App\Core\Hours\OpeningHours;
use DateTimeImmutable;
use Nata\ORM\TableRegistry;
use Normalizer;
use Pharmacies\Model\Table\PharmacyShifts;
use Throwable;

/**
 * Import of the concelho's schedule from a CSV file (management area): one
 * shift per line, «farmácia; início; fim» and optionally a note, as a
 * spreadsheet saves it (semicolons or commas, with or without a heading
 * line). The pharmacy is found by its name or short name (without telling
 * capitals or accents apart); the start and end are local dates with the
 * time («13/12/2026 09:00», «2026-12-13 9h00»).
 *
 * The file is checked whole before anything is saved: one wrong line and
 * nothing changes. Saving replaces the shifts that start inside the period
 * of the file, so importing the same file twice changes nothing.
 */
class ScheduleImport {

/**
 * Types a CSV file is detected as (by its content): MIME type => extension.
 *
 * @var array<string, string>
 */
    public const TYPES = ['text/csv' => 'csv', 'text/plain' => 'csv', 'application/csv' => 'csv'];

/**
 * Most lines of a file.
 *
 * @var int
 */
    public const MAX_LINES = 1000;

/**
 * The shifts read from the file (pharmacy_id, starts_at and ends_at in UTC,
 * notes), or empty when there are errors.
 *
 * @var array<int, array{pharmacy_id: int, starts_at: string, ends_at: string, notes: string|null}>
 */
    private array $_shifts = [];

/**
 * Problems, one per line of the file («Linha 3: …»).
 *
 * @var array<int, string>
 */
    private array $_errors = [];

/**
 * Reads a file.
 *
 * @param string $content Content of the CSV file.
 * @return self
 */
    public static function read(string $content): self {
        $import = new self();
        $import->_parse($content);

        return $import;
    }

/**
 * Problems found (none when the file can be saved).
 *
 * @return array<int, string>
 */
    public function errors(): array {
        return $this->_errors;
    }

/**
 * The shifts read.
 *
 * @return array<int, array{pharmacy_id: int, starts_at: string, ends_at: string, notes: string|null}>
 */
    public function shifts(): array {
        return $this->_shifts;
    }

/**
 * Saves the shifts in one transaction, replacing those that start inside
 * the period of the file.
 *
 * @return int Shifts saved.
 * @throws \Throwable What the database threw (nothing changed).
 */
    public function save(): int {
        if ($this->_errors !== [] || $this->_shifts === []) {
            return 0;
        }
        $table = TableRegistry::get('Pharmacies.PharmacyShifts');
        $from = min(array_column($this->_shifts, 'starts_at'));
        $until = max(array_column($this->_shifts, 'ends_at'));
        $connection = $table->connection();
        $connection->beginTransaction();
        try {
            $table->deleteAll(['starts_at >=' => $from, 'starts_at <' => $until]);
            foreach ($this->_shifts as $shift) {
                $table->save($table->newEntity($shift));
            }
            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return count($this->_shifts);
    }

/**
 * A local date and time as people write it, in UTC, or null.
 *
 * @param string $value «13/12/2026 09:00», «13-12-2026 9h00», «2026-12-13 09:00», «2026-12-13T09:00».
 * @return string|null Y-m-d H:i:s (UTC).
 */
    public static function moment(string $value): ?string {
        $value = trim($value);
        if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})[ T]+(\d{1,2})[:h](\d{2})$/i', $value, $matches)) {
            [$day, $month, $year] = [(int)$matches[1], (int)$matches[2], (int)$matches[3]];
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})[ T]+(\d{1,2})[:h](\d{2})(?::\d{2})?$/i', $value, $matches)) {
            [$year, $month, $day] = [(int)$matches[1], (int)$matches[2], (int)$matches[3]];
        } else {
            return null;
        }
        [$hour, $minute] = [(int)$matches[4], (int)$matches[5]];
        if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59) {
            return null;
        }
        $local = new DateTimeImmutable(sprintf('%04d-%02d-%02d %02d:%02d:00', $year, $month, $day, $hour, $minute), OpeningHours::zone());

        return PharmacyShifts::utc($local);
    }

/**
 * Reads the lines.
 *
 * @param string $content Content of the file.
 * @return void
 */
    private function _parse(string $content): void {
        $content = (string)preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = (string)mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $firstLine = (string)($lines[0] ?? '');
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
        $pharmacies = $this->_pharmacyNames();
        $shifts = [];
        $count = 0;
        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }
            $number = $index + 1;
            $cells = array_map('trim', str_getcsv($line, $delimiter, '"', ''));
            if ($index === 0 && self::moment((string)($cells[1] ?? '')) === null) {
                // A heading line («Farmácia; Início; Fim»).
                continue;
            }
            if (++$count > self::MAX_LINES) {
                $this->_errors[] = sprintf('O ficheiro tem mais de %d turnos: divida-o em partes.', self::MAX_LINES);
                break;
            }
            if (count($cells) < 3) {
                $this->_errors[] = sprintf('Linha %d: faltam colunas (farmácia, início e fim).', $number);
                continue;
            }
            $pharmacyId = $pharmacies[self::_fold($cells[0])] ?? null;
            $startsAt = self::moment($cells[1]);
            $endsAt = self::moment($cells[2]);
            if ($pharmacyId === null) {
                $this->_errors[] = sprintf('Linha %d: a farmácia «%s» não está na lista das farmácias.', $number, $cells[0]);
                continue;
            }
            if ($startsAt === null || $endsAt === null) {
                $this->_errors[] = sprintf('Linha %d: escreva o início e o fim com o dia e a hora, por exemplo 13/12/2026 09:00.', $number);
                continue;
            }
            if ($endsAt <= $startsAt) {
                $this->_errors[] = sprintf('Linha %d: o fim tem de ser depois do início.', $number);
                continue;
            }
            $note = trim((string)($cells[3] ?? ''));
            $shifts[] = ['pharmacy_id' => $pharmacyId, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'notes' => $note === '' ? null : mb_substr($note, 0, 255)];
        }
        if ($this->_errors === [] && $shifts === []) {
            $this->_errors[] = 'O ficheiro não tem turnos.';
        }
        $this->_shifts = $this->_errors === [] ? $shifts : [];
    }

/**
 * The pharmacies by their folded name and short name.
 *
 * @return array<string, int>
 */
    private function _pharmacyNames(): array {
        $names = [];
        foreach (TableRegistry::get('Pharmacies.Pharmacies')->byId() as $id => $pharmacy) {
            $names[self::_fold((string)$pharmacy->name)] = $id;
            if (trim((string)$pharmacy->short_name) !== '') {
                $names[self::_fold((string)$pharmacy->short_name)] = $id;
            }
        }

        return $names;
    }

/**
 * A name without capitals, accents or repeated spaces.
 *
 * @param string $text Text.
 * @return string
 */
    private static function _fold(string $text): string {
        $decomposed = (string)Normalizer::normalize(mb_strtolower(trim($text)), Normalizer::FORM_D);

        return (string)preg_replace(['/\p{Mn}+/u', '/\s+/u'], ['', ' '], $decomposed);
    }

}
