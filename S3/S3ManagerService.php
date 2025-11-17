<?php
declare(strict_types=1);

namespace services\S3;

use Aws\Exception\AwsException;
use DateTime;
use GuzzleHttp\Promise\Utils;
use services\Logger\Contracts\LoggerInterface;
use services\S3\Contracts\S3StorageInterface;
use services\S3\Exceptions\S3Exception;
use Throwable;

final class S3ManagerService implements S3StorageInterface
{
    /** @var S3ClientFactory */
    private $s3ClientFactory;

    /** @var LoggerInterface */
    private $logger;

    /** @var ?string */
    private $bucket;

    public function __construct(LoggerInterface $logger, S3ClientFactory $s3ClientFactory)
    {
        $this->logger = $logger;
        $this->s3ClientFactory = $s3ClientFactory;
    }

    public function getBucket(): ?string
    {
        return $this->bucket;
    }

    public function setBucket(string $bucket): void
    {
        $this->bucket = $bucket;
    }

    public function hasBucket(): bool
    {
        return $this->bucket !== null;
    }

    public function createBucket(string $bucket): bool
    {
        try {
            $responseData = [
                'Bucket' => $bucket,
                'ACL' => 'private',
            ];
            $this->s3ClientFactory->getClient()->createBucket($responseData);

            $this->s3ClientFactory->getClient()->waitUntil('BucketExists', [
                'Bucket' => $bucket,
            ]);

            $this->logger->info("Bucket - $bucket создан!");

            return true;
        } catch (AwsException $e) {
            if ($e->getStatusCode() === 409) {
                throw S3Exception::bucketNotFound($bucket);
            }

            $this->logger->exception($e, $responseData);

            return false;
        }
    }

    public function download(string $key): string
    {
        $this->assertBucket();

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Key' => $key,
            ];
            $result = $this->s3ClientFactory->getClient()->getObject($responseData);

            return (string) $result['Body']->getContents();
        } catch (AwsException $e) {
            if ($e->getStatusCode() === 404) {
                throw S3Exception::objectNotFound($key);
            }

            $this->logger->exception($e, $responseData);

            throw S3Exception::downloadFailed($key, $e->getMessage(), $e);
        }
    }

    public function upload(string $key, string $content): void
    {
        $this->assertBucket();

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Key' => $key,
                'Body' => $content,
            ];

            $this->s3ClientFactory->getClient()->putObject($responseData);
        } catch (AwsException $e) {
            unset($responseData['Body']);
            $this->logger->exception($e, $responseData);

            throw S3Exception::uploadFailed($key, $e->getMessage(), $e);
        }
    }

    /**
     * @param array{key:string, content:string}[] $objects
     * @return array<string, bool>
     */
    public function multiUpload(array $objects): array
    {
        $this->assertBucket();

        $files = [];
        $chunks = array_chunk($objects, self::CONCURRENCY_LIMIT);

        foreach ($chunks as $chunk) {
            $promises = [];

            foreach ($chunk as $item) {
                try {
                    $responseData = [
                        'Bucket' => $this->getBucket(),
                        'Key' => $item['key'],
                        'Body' => $item['content'],
                    ];
                    $promises[$item['key']] = $this->s3ClientFactory->getClient()->putObjectAsync($responseData);
                } catch (Throwable $e) {
                    unset($responseData['Body']);
                    $this->logger->exception($e, ['Key' => $item['key']]);

                    throw S3Exception::any($e->getMessage(), $e);
                }
            }

            try {
                $results = Utils::settle($promises)->wait();
            } catch (Throwable $e) {
                $this->logger->exception($e, ['keys' => array_keys($promises)]);

                throw S3Exception::any($e->getMessage(), $e);
            }

            foreach ($results as $key => $result) {
                if ($result['state'] === 'fulfilled') {
                    $files[$key] = true;

                    continue;
                }

                $files[$key] = false;

                $this->logger->exception($result['reason'], ['Key' => $key]);
            }
        }

        return $files;
    }

    /**
     * @param string[] $keys
     * @return array<string, ?string>
     */
    public function multiDownload(array $keys): array
    {
        $this->assertBucket();

        $files = [];
        $chunks = array_chunk($keys, self::CONCURRENCY_LIMIT);

        foreach ($chunks as $chunk) {
            $promises = [];

            foreach ($chunk as $key) {
                try {
                    $responseData = [
                        'Bucket' => $this->getBucket(),
                        'Key' => $key,
                    ];

                    $promises[$key] = $this->s3ClientFactory->getClient()->getObjectAsync($responseData);

                } catch (Throwable $e) {
                    $this->logger->exception($e, ['Key' => $key]);

                    throw S3Exception::any($e->getMessage(), $e);
                }
            }

            try {
                $results = Utils::settle($promises)->wait();
            } catch (Throwable $e) {
                $this->logger->exception($e, ['keys' => array_keys($promises)]);

                throw S3Exception::any($e->getMessage(), $e);
            }

            foreach ($results as $key => $result) {
                if ($result['state'] === 'fulfilled') {
                    $files[$key] = (string)$result['value']['Body']->getContents();

                    continue;
                }

                $files[$key] = null;
                
                $this->logger->exception($result['reason'], ['Key' => $key]);
            }
        }

        return $files;
    }

    /**
     * @return array{
     *     files: string[],
     *     nextContinuationToken: ?string
     *  }
     */
    public function list(string $prefix = '', ?string $continuationToken = null): array
    {
        $this->assertBucket();

        $files = [];

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Prefix' => $prefix
            ];

            if ($continuationToken !== null) {
                $responseData['ContinuationToken'] = $continuationToken;
            }

            $result = $this->s3ClientFactory->getClient()->listObjectsV2($responseData);

            if (isset($result['Contents'])) {
                foreach ($result['Contents'] as $object) {
                    $files[] = $object['Key'];
                }
            }

            return [
                'files' => $files,
                'nextContinuationToken' => $result['NextContinuationToken'] ?? null,
            ];
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            throw S3Exception::any($e->getMessage(), $e);
        }
    }

    public function delete(string $key): void
    {
        $this->assertBucket();

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Key' => $key,
            ];

            $this->s3ClientFactory->getClient()->deleteObject($responseData);
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            throw S3Exception::deleteFailed($key, $e->getMessage(), $e);
        }
    }

    /**
     * @param string[] $keys
     * @return array
     */
    public function multiDelete(array $keys): array
    {
        $this->assertBucket();

        $deleted = [];

        try {
            $objects = array_map(static function (string $k) {
                return ['Key' => $k];
            }, $keys);

            $responseData = [
                'Bucket' => $this->getBucket(),
                'Delete' => [
                    'Objects' => $objects,
                    'Quiet' => true
                ],
            ];
            $result = $this->s3ClientFactory->getClient()->deleteObjects($responseData);

            if (isset($result['Deleted']) && is_array($result['Deleted'])) {
                foreach ($result['Deleted'] as $item) {
                    $deleted[] = $item['Key'];
                }
            }

            return $deleted;
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            throw S3Exception::any($e->getMessage(), $e);
        }
    }

    public function getPresignedUrl(string $key): string
    {
        $this->assertBucket();

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Key' => $key,
            ];
            $cmd = $this->s3ClientFactory->getClient()->getCommand('GetObject', $responseData);

            $expiresSeconds = min(
                $this->s3ClientFactory->getConfig()->presignedUrlExpireSeconds(),
                self::MIN_PRESIGNED_URL_EXPIRE_SECONDS
            );
            $request = $this->s3ClientFactory->getClient()->createPresignedRequest(
                $cmd,
                new DateTime("+$expiresSeconds seconds")
            );

            return (string) $request->getUri();
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            throw S3Exception::presignedUrlGenerationFailed($key, $e->getMessage(), $e);
        }
    }

    public function exists(string $key): bool
    {
        $this->assertBucket();

        try {
            $responseData = [
                'Bucket' => $this->getBucket(),
                'Key' => $key,
            ];
            $this->s3ClientFactory->getClient()->headObject($responseData);

            return true;
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            return false;
        }
    }

    public function checkBucket(string $bucket): bool
    {
        try {
            $responseData = [
                'Bucket' => $bucket
            ];
            $this->s3ClientFactory->getClient()->headBucket($responseData);

            return true;
        } catch (AwsException $e) {
            $this->logger->exception($e, $responseData);

            return false;
        }
    }

    /**
     * @param array<string, false|true|?string> $multiResult
     * @return string[]
     */
    public function getFailedFromMultiResult(array $multiResult): array
    {
        /** @var ?string|bool $value */
        return array_keys(array_filter($multiResult, static function ($value) {
            return $value === false || $value === null;
        }));
    }

    /**
     * @throws S3Exception
     */
    private function assertBucket(): void
    {
        if (!$this->hasBucket()) {
            throw S3Exception::missingBucket();
        }
    }
}
