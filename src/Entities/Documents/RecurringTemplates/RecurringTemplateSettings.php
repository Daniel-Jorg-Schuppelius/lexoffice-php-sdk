<?php
/*
 * Created on   : Sun Oct 06 2024
 * Author       : Daniel Jörg Schuppelius
 * Author Uri   : https://schuppelius.org
 * Filename     : RecurringTemplateSettings.php
 * License      : MIT License
 * License Uri  : https://opensource.org/license/mit
 */

declare(strict_types=1);

namespace Lexoffice\Entities\Documents\RecurringTemplates;

use DateTime;
use Lexoffice\Contracts\Abstracts\NamedEntity;
use Lexoffice\Enums\{ExecutionInterval, ExecutionStatus, ShippingType};
use Psr\Log\LoggerInterface;

class RecurringTemplateSettings extends NamedEntity {
    protected RecurringTemplateSettingsID $id;
    protected ?DateTime $startDate = null;
    protected ?DateTime $nextExecutionDate = null;
    protected ?DateTime $lastExecutionDate = null;
    protected ?DateTime $endDate = null;
    protected bool $finalize;
    protected ?ShippingType $shippingType = null;
    protected ?bool $retroactiveInvoice = null;
    protected ?ExecutionInterval $executionInterval = null;
    protected bool $lastExecutionFailed;
    protected ?string $lastExecutionErrorMessage = null;
    protected ?ExecutionStatus $executionStatus = null;

    /**
     * @param array<string, mixed>|object|null $data
     */
    public function __construct($data = null, ?LoggerInterface $logger = null) {
        parent::__construct($data, $logger);
    }

    public function getId(): RecurringTemplateSettingsID {
        return $this->id;
    }

    public function getStartDate(): ?DateTime {
        return $this->startDate;
    }

    public function getNextExecutionDate(): ?DateTime {
        return $this->nextExecutionDate;
    }

    /** Tag der letzten erzeugten Rechnung; null, solange die Vorlage nie lief. */
    public function getLastExecutionDate(): ?DateTime {
        return $this->lastExecutionDate ?? null;
    }

    public function getEndDate(): ?DateTime {
        return $this->endDate;
    }

    /** Die erste Rechnung entsteht ein Intervall vor dem Startdatum. */
    public function isRetroactiveInvoice(): bool {
        return $this->retroactiveInvoice ?? false;
    }

    public function setFinalize(bool $finalize): void {
        $this->finalize = $finalize;
    }

    public function getShippingType(): ?ShippingType {
        return $this->shippingType;
    }

    public function getExecutionInterval(): ?ExecutionInterval {
        return $this->executionInterval;
    }

    public function getLastExecutionErrorMessage(): ?string {
        return $this->lastExecutionErrorMessage;
    }

    public function getExecutionStatus(): ?ExecutionStatus {
        return $this->executionStatus;
    }

    public function setStartDate(DateTime $startDate): void {
        $this->startDate = $startDate;
    }

    public function setNextExecutionDate(DateTime $nextExecutionDate): void {
        $this->nextExecutionDate = $nextExecutionDate;
    }

    public function setEndDate(DateTime $endDate): void {
        $this->endDate = $endDate;
    }

    public function setShippingType(ShippingType $shippingType): void {
        $this->shippingType = $shippingType;
    }

    public function setExecutionInterval(ExecutionInterval $executionInterval): void {
        $this->executionInterval = $executionInterval;
    }

    public function isFinalize(): bool {
        return $this->finalize;
    }

    public function isLastExecutionFailed(): bool {
        return $this->lastExecutionFailed;
    }

    public function toArray(): array {
        return $this->getArray(false, true, 'Y-m-d');
    }

    /**
     * @return list<string>
     */
    protected function requiredEnums(): array {
        return ['shippingType', 'executionInterval', 'executionStatus'];
    }
}
