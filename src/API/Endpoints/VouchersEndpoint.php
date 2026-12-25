<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : VouchersEndpoint.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\API\Endpoints;

use APIToolkit\Contracts\Interfaces\NamedEntityInterface;
use APIToolkit\Entities\ID;
use APIToolkit\Exceptions\NotAllowedException;
use InvalidArgumentException;
use Lexoffice\Contracts\Abstracts\PagedEndpointAbstract;
use Lexoffice\Contracts\Interfaces\API\SearchableEndpointInterface;
use Lexoffice\Contracts\Traits\MultipartUploadTrait;
use Lexoffice\Entities\Files\{File, FileResource};
use Lexoffice\Entities\Vouchers\{Voucher, VoucherResource, VouchersPage};

class VouchersEndpoint extends PagedEndpointAbstract implements SearchableEndpointInterface {
    use MultipartUploadTrait;

    protected string $endpoint = 'vouchers';

    public const UPLOAD_TIMEOUT = 120.0;

    public function create(NamedEntityInterface $data, ?ID $id = null): VoucherResource {
        self::logDebug('Creating voucher', ['endpoint' => $this->endpoint]);

        return self::logInfoWithTimer(function () use ($data) {
            $response = $this->client->post($this->getEndpointUrl(), [
                'json' => $data->toArray(),
            ]);
            // Dokumentiert ist 201 Created; ältere Antworten kamen mit 200.
            $body = $this->handleResponse($response, [200, 201]);

            return VoucherResource::fromJson($body);
        }, 'Voucher created');
    }

    public function get(?ID $id = null): Voucher {
        if (is_null($id)) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'ID is required for getting a voucher');
        }

        self::logDebug('Fetching voucher', ['id' => $id->toString()]);

        return self::logDebugWithTimer(
            fn () => Voucher::fromJson(parent::getContents([], [], "{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()))),
            "Voucher fetched (ID: {$id->toString()})"
        );
    }

    public function update(ID $id, NamedEntityInterface $data): VoucherResource {
        self::logDebug('Updating voucher', ['id' => $id->toString()]);

        return self::logInfoWithTimer(function () use ($id, $data) {
            $response = $this->client->put("{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()), [
                'json' => $data->toArray(),
            ]);
            $body = $this->handleResponse($response, 200);

            return VoucherResource::fromJson($body);
        }, "Voucher updated (ID: {$id->toString()})");
    }

    public function delete(ID $id): bool {
        self::logErrorAndThrow(NotAllowedException::class, 'Vouchers cannot be deleted');
    }

    /**
     * Datei (PDF, Bild oder E-Rechnungs-XML) an einen bestehenden Beleg hängen
     * (`POST vouchers/{id}/files`). Anders als `files` legt das keinen
     * zusätzlichen Beleg an; eine bereits bekannte Datei liefert ihre ID zurück.
     */
    public function addFile(ID $id, File $file): FileResource {
        return $this->uploadMultipart("{$this->getEndpointUrl()}/" . self::pathSegment($id->toString()) . '/files', $file, [], [200, 201, 202]);
    }

    public function search(array $queryParams = [], array $options = []): VouchersPage {
        if (!isset($queryParams['voucherNumber'])) {
            self::logErrorAndThrow(InvalidArgumentException::class, 'voucherNumber is required in $queryParams');
        }

        self::logDebug('Searching vouchers', ['queryParams' => $queryParams]);

        return self::logDebugWithTimer(
            fn () => VouchersPage::fromJson(parent::getContents(self::encodeSearchTexts($queryParams), $options)),
            'Vouchers search completed'
        );
    }
}
