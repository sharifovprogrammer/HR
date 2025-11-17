<?php
declare(strict_types=1);

namespace services\S3;

final class S3ErrorCodes
{
    /** @var int */
    public const ANY = 1100;

    /** @var int */
    public const EMPTY_CREDENTIALS = 1101;

    /** @var int */
    public const INVALID_SECRETS = 1102;

    /** @var int */
    public const CONNECTION_FAILED = 1103;

    /** @var int */
    public const MISSING_BUCKET = 1104;

    /** @var int */
    public const BUCKET_NOT_FOUND = 1105;

    /** @var int */
    public const OBJECT_NOT_FOUND = 1106;

    /** @var int */
    public const UPLOAD_FAILED = 1107;

    /** @var int */
    public const DOWNLOAD_FAILED = 1108;

    /** @var int */
    public const DELETE_FAILED = 1109;

    /** @var int */
    public const PRESIGNED_URL_GENERATION_FAILED = 1110;
}
