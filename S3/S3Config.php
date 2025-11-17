<?php
declare(strict_types=1);

namespace services\S3;

use Aws\SecretsManager\SecretsManagerClient;
use services\Env;
use services\S3\Exceptions\S3Exception;

final class S3Config
{
    /** @var string */
    private $region;

    /** @var string */
    private $endpoint;

    /** @var string */
    private $key;

    /** @var string */
    private $secret;

    /** @var ?bool */
    private $usePathStyleEndpoint;

    /** @var ?bool */
    private $suppressPhpDeprecationWarning;

    /** @var int */
    private $presignedUrlExpireSeconds;

    public function __construct(
        string $region,
        string $endpoint,
        string $key,
        string $secret,
        ?bool $usePathStyleEndpoint,
        ?bool $suppressPhpDeprecationWarning,
        int $presignedUrlExpireSeconds
    ) {
        $this->region = $region;
        $this->endpoint = $endpoint;
        $this->key = $key;
        $this->secret = $secret;
        $this->usePathStyleEndpoint = $usePathStyleEndpoint;
        $this->suppressPhpDeprecationWarning = $suppressPhpDeprecationWarning;
        $this->presignedUrlExpireSeconds = $presignedUrlExpireSeconds;
    }

    public function region(): string
    {
        return $this->region;
    }

    public function endpoint(): string
    {
        return $this->endpoint;
    }

    public function key(): string
    {
        return $this->key;
    }

    public function secret(): string
    {
        return $this->secret;
    }

    public function usePathStyleEndpoint(): ?bool
    {
        return $this->usePathStyleEndpoint;
    }

    public function suppressPhpDeprecationWarning(): ?bool
    {
        return $this->suppressPhpDeprecationWarning;
    }

    public function presignedUrlExpireSeconds(): int
    {
        return $this->presignedUrlExpireSeconds;
    }

    public static function fromEnv(): S3Config
    {
        $configParams = [
            'region' => Env::get('S3_FRONT_REGION'),
            'endpoint' => Env::get('S3_FRONT_ENDPOINT'),
            'key' => Env::get('S3_FRONT_KEY'),
            'secret' => Env::get('S3_FRONT_SECRET'),
            'usePathStyleEndpoint' => (bool) Env::get('S3_USE_PATH_STYLE_ENDPOINT'),
            'suppressPhpDeprecationWarning' => (bool) Env::get('S3_SUPPRESS_PHP_DEPRECATION_WARNING'),
            'presignedUrlExpireSeconds' => (int) Env::get('S3_PRESIGNED_URL_EXPIRE_SECONDS'),
        ];

        return new self(...$configParams);
    }

    public static function fromSecretsManager(): S3Config
    {
        $configParams = [
            'region' => Env::get('S3_FRONT_REGION'),
        ];

        $client = new SecretsManagerClient([
            'version' => 'latest',
            'region' => $configParams['region'],
        ]);

        $secretValues = $client->getSecretValue(['SecretId' => Env::get('S3_CREDENTIAL_ID')]);

        if (empty($secretValues['SecretString'])) {
            throw S3Exception::invalidSecrets();
        }

        $credentials = json_decode($secretValues['SecretString'], true);

        $configParams['endpoint'] = $credentials['endpoint'];
        $configParams['key'] = $credentials['key'];
        $configParams['secret'] = $credentials['secret'];
        $configParams['usePathStyleEndpoint'] = (bool) Env::get('S3_USE_PATH_STYLE_ENDPOINT');
        $configParams['suppressPhpDeprecationWarning'] = (bool) Env::get('S3_SUPPRESS_PHP_DEPRECATION_WARNING');
        $configParams['presignedUrlExpireSeconds'] = (int) Env::get('S3_PRESIGNED_URL_EXPIRE_SECONDS');

        return new self(...$configParams);
    }
}
