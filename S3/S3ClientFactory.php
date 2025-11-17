<?php
declare(strict_types=1);

namespace services\S3;

use Aws\S3\S3Client;
use services\S3\Exceptions\S3Exception;
use Throwable;

final class S3ClientFactory
{
    /** @var S3Config */
    private $s3Config;

    /** @var ?S3Client */
    private $client;

    public function __construct(S3Config $s3Config)
    {
        $this->s3Config = $s3Config;
    }

    public function getConfig(): S3Config
    {
        return $this->s3Config;
    }

    public function getClient(): S3Client
    {
        if ($this->client === null) {
            $this->createClient();
        }

        return $this->client;
    }

    public function createClient(): void
    {
        if ($this->s3Config->key() === '' || $this->s3Config->secret() === '') {
            throw S3Exception::emptyCredentials();
        }

        try {
            $params = [
                'version' => 'latest',
                'region'  => $this->s3Config->region(),
                'credentials' => [
                    'key' => $this->s3Config->key(),
                    'secret' => $this->s3Config->secret(),
                ],
            ];

            if ($this->s3Config->endpoint() !== '') {
                $params['endpoint'] = $this->s3Config->endpoint();
            }

            if ($this->s3Config->usePathStyleEndpoint() !== null) {
                $params['use_path_style_endpoint'] = $this->s3Config->usePathStyleEndpoint();
            }

            if ($this->s3Config->suppressPhpDeprecationWarning() !== null) {
                $params['suppress_php_deprecation_warning'] = $this->s3Config->suppressPhpDeprecationWarning();
            }

            $this->client = new S3Client($params);
        } catch (Throwable $e) {
            throw S3Exception::connectionFailed($e->getMessage(), $e);
        }
    }

    public function resetClient(): void
    {
        $this->client = null;
    }
}
