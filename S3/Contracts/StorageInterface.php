<?php
declare(strict_types=1);

namespace services\S3\Contracts;

interface StorageInterface
{
    public function upload(string $key, string $content): void;

    public function download(string $key): string;

    public function delete(string $key): void;

    public function exists(string $key): bool;
}
