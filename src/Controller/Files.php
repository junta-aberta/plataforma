<?php
/**
 * Junta Aberta
 *
 * @license EUPL-1.2
 */

namespace App\Controller;

use App\Core\Files\FilePolicy;
use App\Core\Files\FileStorage;
use Nata\ORM\TableRegistry;
use NotFoundException;

/**
 * The only path to the private files of the tenants.
 *
 * The file is looked up in the domain table (only the tenant of the request)
 * and the policy of its category has to allow it. A missing file, a file of
 * another tenant or one without permission: always 404, so as not to reveal
 * that it exists.
 */
class Files extends App {

/**
 * serve() is open to the Auth component: some files are public to the
 * fregueses (and visitors), and the FilePolicy of each category decides who
 * gets each file.
 *
 * @return mixed
 */
    public function beforeFilter() {
        $result = parent::beforeFilter();
        $this->Auth->allow(['serve']);

        return $result;
    }

/**
 * Sends a private file.
 *
 * @param string|null $uuid UUID of the file.
 * @return \Nata\Http\Response
 * @throws \NotFoundException Missing, of another tenant or without permission.
 */
    public function serve($uuid = null) {
        $uuid = strtolower((string)$uuid);
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid)) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }

        $file = TableRegistry::get('Files.Files')->privateByUuid($uuid);
        if ($file === null || !FilePolicy::allows($file, $this->request)) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }

        $download = $file->mime !== 'application/pdf' && !str_starts_with((string)$file->mime, 'image/');
        $this->autoRender = false;
        $this->response->header([
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        // In an object storage: a signed address that expires in a few minutes, after the checks above.
        $signedUrl = FileStorage::signedUrl($file, $download);
        if ($signedUrl !== null) {
            $this->response->statusCode(302);
            $this->response->header('Location', $signedUrl);

            return $this->response;
        }

        $path = FileStorage::localPath((string)$file->path, (string)$file->store);
        if ($path === null) {
            throw new NotFoundException('Ficheiro não encontrado.');
        }
        $this->response->type((string)$file->mime);
        $this->response->file($path, [
            'name' => (string)$file->name,
            'download' => $download,
        ]);

        return $this->response;
    }

}
