<?php

declare(strict_types=1);

use Spider\Http\Factory\StreamFactory;
use Spider\Http\Factory\UploadedFileFactory;
use Spider\Http\Factory\UriFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

// The PSR-7 integration suite (tests/Contract/Psr7) builds the URIs, streams
// and uploaded files it passes around through these factories. Without them
// it silently falls back to whichever other PSR-7 library is installed.
define('URI_FACTORY', UriFactory::class);
define('STREAM_FACTORY', StreamFactory::class);
define('UPLOADED_FILE_FACTORY', UploadedFileFactory::class);
