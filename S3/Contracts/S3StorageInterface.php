<?php
declare(strict_types=1);

namespace services\S3\Contracts;

interface S3StorageInterface extends StorageInterface
{
    /** @var int */
    public const MIN_PRESIGNED_URL_EXPIRE_SECONDS = 300;

    /** @var int */
    public const CONCURRENCY_LIMIT = 100;

    public function getBucket(): ?string;

    public function setBucket(string $bucket): void;

    public function hasBucket(): bool;

    public function createBucket(string $bucket): bool;

    public function checkBucket(string $bucket): bool;

    public function list(string $prefix = '', ?string $continuationToken = null): array;

    public function multiUpload(array $objects): array;

    public function multiDownload(array $keys): array;

    public function multiDelete(array $keys): array;

    public function getPresignedUrl(string $key): string;

    public function getFailedFromMultiResult(array $multiResult): array;
}
