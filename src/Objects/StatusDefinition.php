<?php

namespace Oxemis\OxiSms\Objects;

/**
 * A possible status of a message, as returned by GET /status/list
 * (https://api.oxisms.com/doc/#/tracking/get_status_list).
 */
class StatusDefinition extends ApiObject
{

    private ?int $statusCode = null;
    private string $statusDesc = "";
    private string $statusDescDetail = "";
    private string $statusDescFr = "";
    private string $statusDescDetailFr = "";

    /** Code of the status (MessageStatus::getStatusCode()). */
    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    protected function setStatusCode(mixed $value): void
    {
        $this->statusCode = self::toNullableInt($value);
    }

    /** Short description, in English. */
    public function getStatusDesc(): string
    {
        return $this->statusDesc;
    }

    protected function setStatusDesc(mixed $value): void
    {
        $this->statusDesc = self::toStr($value);
    }

    /** Long description, in English. */
    public function getStatusDescDetail(): string
    {
        return $this->statusDescDetail;
    }

    protected function setStatusDescDetail(mixed $value): void
    {
        $this->statusDescDetail = self::toStr($value);
    }

    /** Short description, in French. */
    public function getStatusDescFr(): string
    {
        return $this->statusDescFr;
    }

    protected function setStatusDescFr(mixed $value): void
    {
        $this->statusDescFr = self::toStr($value);
    }

    /** Long description, in French. */
    public function getStatusDescDetailFr(): string
    {
        return $this->statusDescDetailFr;
    }

    protected function setStatusDescDetailFr(mixed $value): void
    {
        $this->statusDescDetailFr = self::toStr($value);
    }

}
