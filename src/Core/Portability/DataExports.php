<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Core\Portability;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Actor;
use App\Core\Mail\TenantMail;
use App\Core\Tenancy\TenantContext;
use Nata\Core\Configure;
use Nata\Log\Log;
use Nata\ORM\Entity;
use Nata\ORM\TableRegistry;
use Throwable;

/**
 * The exports of the current freguesia (table data_exports): a junta admin
 * asks for one in /gestao/exportar (request()), the scheduled_run builds it
 * (runPending(), TenantExport) and emails who asked, the page offers the
 * download (path()) until Exports.keepDays, and the retention_purge deletes
 * the file (purge()). Asking, downloading and the import are in the audit_log.
 *
 * The ZIPs are in Exports.dir/{tenant_id}/, outside the freguesia's folders,
 * so an export never contains another one.
 */
final class DataExports {

/**
 * Statuses: waiting for the scheduled_run, being built, ready to download,
 * failed, and deleted after the days it is kept.
 *
 * @var array<string, string>
 */
    public const LABELS = [
        'pending' => 'Em preparação',
        'running' => 'Em preparação',
        'ready' => 'Pronta',
        'failed' => 'Falhou',
        'expired' => 'Apagada',
    ];

/**
 * Asks for an export (one at a time: while one is being prepared, that one).
 *
 * @param \Nata\ORM\Entity $user Junta admin who asks.
 * @param string|null $ip IP of the request (audit).
 * @return \Nata\ORM\Entity The export.
 */
    public static function request(Entity $user, ?string $ip = null): Entity {
        $table = TableRegistry::get('Portability.DataExports');
        $open = $table->find()->where(['DataExports.status IN' => ['pending', 'running']])->first();
        if ($open !== null) {
            return $open;
        }
        $export = $table->save(['requested_by' => (int)$user->id, 'status' => 'pending']);
        AuditLogger::event('tenant.export_requested', Actor::user($user), TenantContext::id(), 'Data export requested', ['export_id' => (int)$export->id], $ip);

        return $export;
    }

/**
 * Builds the export waiting in the current freguesia, if any (scheduled_run).
 * An export left "running" for Exports.staleHours (the process died) fails.
 *
 * @param int|null $now Reference instant.
 * @return string|null Summary for the log.
 */
    public static function runPending(?int $now = null): ?string {
        $now = $now ?? time();
        $table = TableRegistry::get('Portability.DataExports');
        $table->updateAll(
            ['status' => 'failed', 'error' => 'A preparação foi interrompida.', 'finished_at' => gmdate('Y-m-d H:i:s', $now)],
            ['status' => 'running', 'started_at <' => gmdate('Y-m-d H:i:s', $now - (int)Configure::read('Exports.staleHours') * 3600)]
        );
        $export = $table->find()->where(['DataExports.status' => 'pending'])->order(['DataExports.id' => 'ASC'])->first();
        if ($export === null) {
            return null;
        }
        // Only one process takes it (two scheduled_run at the same time).
        $taken = $table->updateAll(['status' => 'running', 'started_at' => gmdate('Y-m-d H:i:s', $now)], ['id' => (int)$export->id, 'status' => 'pending']);
        if ($taken !== 1) {
            return null;
        }

        $fileName = 'exportacao-' . gmdate('Ymd-His', $now) . '-' . bin2hex(random_bytes(6)) . '.zip';
        $directory = self::directory();
        if (!is_dir($directory)) {
            mkdir($directory, 0770, true);
        }
        try {
            $result = TenantExport::build(TenantContext::id(), $directory . $fileName, $now, ExportRestrictions::excludedFor((int)$export->requested_by));
        } catch (Throwable $throwable) {
            Log::error('Data export ' . $export->id . ' failed: ' . $throwable->getMessage());
            $table->updateAll(
                ['status' => 'failed', 'error' => 'Não foi possível preparar a exportação. Peça de novo; se voltar a falhar, contacte quem gere a plataforma.', 'finished_at' => gmdate('Y-m-d H:i:s')],
                ['id' => (int)$export->id]
            );

            return 'exportação ' . $export->id . ' falhou: ' . $throwable->getMessage();
        }
        $finished = time();
        $table->updateAll([
            'status' => 'ready',
            'file_name' => $fileName,
            'size' => (int)filesize($directory . $fileName),
            'rows_count' => $result['rows'],
            'files_count' => $result['files'],
            'finished_at' => gmdate('Y-m-d H:i:s', $finished),
            'expires_at' => gmdate('Y-m-d H:i:s', $finished + (int)Configure::read('Exports.keepDays') * 86400),
        ], ['id' => (int)$export->id]);

        $user = TableRegistry::get('Auth.Users')->find()->where(['Users.id' => (int)$export->requested_by, 'Users.active' => 1])->first();
        if ($user !== null) {
            TenantMail::send((string)$user->email, 'A exportação dos dados está pronta', [
                'A exportação de todos os dados da freguesia que pediu está pronta.',
                sprintf('Pode descarregá-la na gestão, em «Exportar dados», durante %d dias; depois é apagada do servidor.', (int)Configure::read('Exports.keepDays')),
                'O ficheiro tem dados pessoais: guarde-o num lugar seguro.',
            ], ['label' => 'Descarregar a exportação', 'url' => TenantMail::url('/gestao/exportar')]);
        }

        return sprintf('exportação %d pronta: %d linhas, %d ficheiros, %d segundos', (int)$export->id, $result['rows'], $result['files'], $finished - $now);
    }

/**
 * The ZIP of a ready export of the current freguesia, or null.
 *
 * @param \Nata\ORM\Entity $export Export.
 * @return string|null Absolute path.
 */
    public static function path(Entity $export): ?string {
        if ($export->status !== 'ready' || !preg_match('/^exportacao-[0-9-]+-[0-9a-f]+\.zip$/', (string)$export->file_name)) {
            return null;
        }
        $path = self::directory() . $export->file_name;

        return is_file($path) ? $path : null;
    }

/**
 * Records a download.
 *
 * @param \Nata\ORM\Entity $export Export.
 * @param \Nata\ORM\Entity $user Who downloads.
 * @param string|null $ip IP of the request.
 * @return void
 */
    public static function recordDownload(Entity $export, Entity $user, ?string $ip = null): void {
        AuditLogger::event('tenant.export_downloaded', Actor::user($user), TenantContext::id(), 'Data export downloaded', ['export_id' => (int)$export->id], $ip);
    }

/**
 * Deletes the files of the exports of the current freguesia past their
 * days (retention_purge); the row stays, as "expired".
 *
 * @param int|null $now Reference instant.
 * @return int Files deleted.
 */
    public static function purge(?int $now = null): int {
        $now = $now ?? time();
        $table = TableRegistry::get('Portability.DataExports');
        $deleted = 0;
        $expired = $table->find()->where(['DataExports.status' => 'ready', 'DataExports.expires_at <' => gmdate('Y-m-d H:i:s', $now)])->toArray();
        foreach ($expired as $export) {
            $path = self::path($export);
            if ($path !== null && unlink($path)) {
                $deleted++;
            }
            $table->updateAll(['status' => 'expired'], ['id' => (int)$export->id]);
        }

        return $deleted;
    }

/**
 * Folder of the current freguesia's exports: {Exports.dir}/{tenant_id}/
 * (by default var/exports/, which the deploy never touches; never inside the
 * folders of the freguesia, which the export itself reads).
 *
 * @return string With a trailing separator.
 */
    public static function directory(): string {
        return rtrim((string)Configure::read('Exports.dir'), '/\\') . DS . TenantContext::id() . DS;
    }

}
