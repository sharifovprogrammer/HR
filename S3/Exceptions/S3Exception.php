<?php
declare(strict_types=1);

namespace services\S3\Exceptions;

use RuntimeException;
use Throwable;
use services\S3\S3ErrorCodes;

final class S3Exception extends RuntimeException
{
    public static function any(string $reason, ?Throwable $prev = null): self
    {
        return new self($reason, S3ErrorCodes::ANY, $prev);
    }

    public static function emptyCredentials(): self
    {
        return new self(
            'Данные для доступа к S3 не заданы!',
            S3ErrorCodes::EMPTY_CREDENTIALS
        );
    }

    public static function invalidSecrets(): self
    {
        return new self(
            'Секретные данные пустые!',
            S3ErrorCodes::INVALID_SECRETS
        );
    }

    public static function connectionFailed(string $reason, ?Throwable $prev = null): self
    {
        return new self(
            "Не удалось подключиться к S3: $reason",
            S3ErrorCodes::CONNECTION_FAILED,
            $prev
        );
    }

    public static function missingBucket(): self
    {
        return new self(
            'Бакет не установлен!',
            S3ErrorCodes::MISSING_BUCKET
        );
    }

    public static function bucketNotFound(string $bucket): self
    {
        return new self(
            sprintf("Бакет '%s' не найден", $bucket),
            S3ErrorCodes::BUCKET_NOT_FOUND
        );
    }

    public static function objectNotFound(string $key): self
    {
        return new self(
            sprintf("Объект '%s' не найден в хранилище", $key),
            S3ErrorCodes::OBJECT_NOT_FOUND
        );
    }

    public static function uploadFailed(string $key, string $reason, ?Throwable $prev = null): self
    {
        return new self(
            sprintf("Ошибка при загрузке объекта '%s': %s", $key, $reason),
            S3ErrorCodes::UPLOAD_FAILED,
            $prev
        );
    }

    public static function downloadFailed(string $key, string $reason, ?Throwable $prev = null): self
    {
        return new self(
            sprintf("Ошибка при скачивании объекта '%s': %s", $key, $reason),
            S3ErrorCodes::DOWNLOAD_FAILED,
            $prev
        );
    }

    public static function deleteFailed(string $key, string $reason, ?Throwable $prev = null): self
    {
        return new self(
            sprintf("Ошибка при удалении объекта '%s': %s", $key, $reason),
            S3ErrorCodes::DELETE_FAILED,
            $prev
        );
    }

    public static function presignedUrlGenerationFailed(string $key, string $reason, ?Throwable $prev = null): self
    {
        return new self(
            sprintf("Ошибка при генерации presigned URL '%s': %s", $key, $reason),
            S3ErrorCodes::PRESIGNED_URL_GENERATION_FAILED,
            $prev
        );
    }
}
