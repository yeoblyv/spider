<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The experimental API is a closed list: every symbol below carries an
 * @experimental tag in its class doc-comment, and no other class under
 * Spider/ does. Adding a symbol to the experimental set, or promoting one
 * to stable, means changing this list together with
 * docs/architecture/stability.md.
 */
final class ExperimentalApiAnnotationTest extends TestCase
{
    /** @return list<class-string> */
    public static function experimentalSymbols(): array
    {
        return [
            // Redis and S3 adapters
            \Spider\Redis\RedisClientInterface::class,
            \Spider\Redis\PredisClient::class,
            \Spider\Cache\RedisCache::class,
            \Spider\Queue\RedisQueue::class,
            \Spider\Queue\QueueEnvelope::class,
            \Spider\Queue\DeadLetterEntry::class,
            \Spider\Http\Session\RedisSessionHandler::class,
            \Spider\Http\RateLimit\RedisRateLimiter::class,
            \Spider\Security\Auth\Throttle\RedisThrottleStore::class,
            \Spider\Filesystem\S3\S3Filesystem::class,
            \Spider\Filesystem\S3\SigV4Signer::class,
            \Spider\Filesystem\Http\HttpClientInterface::class,
            \Spider\Filesystem\Http\HttpResponse::class,
            \Spider\Filesystem\Http\StreamHttpClient::class,
            // Tracing and metrics
            \Spider\Observability\Tracing\Tracer::class,
            \Spider\Observability\Tracing\Span::class,
            \Spider\Observability\Tracing\TraceContext::class,
            \Spider\Observability\Tracing\SpanExporterInterface::class,
            \Spider\Observability\Tracing\LogSpanExporter::class,
            \Spider\Observability\Tracing\OtlpHttpSpanExporter::class,
            \Spider\Http\Middleware\TracingMiddleware::class,
            \Spider\Observability\Metrics\MetricsInterface::class,
            \Spider\Observability\Metrics\InMemoryMetrics::class,
            \Spider\Observability\Metrics\MetricSample::class,
            \Spider\Observability\Metrics\MetricType::class,
            \Spider\Observability\Metrics\PrometheusExporter::class,
            // MFA and passkeys
            \Spider\Security\Auth\Mfa\Base32::class,
            \Spider\Security\Auth\Mfa\MfaProviderInterface::class,
            \Spider\Security\Auth\Mfa\MfaRequiredException::class,
            \Spider\Security\Auth\Mfa\PasskeyProviderInterface::class,
            \Spider\Security\Auth\Mfa\RecoveryCode::class,
            \Spider\Security\Auth\Mfa\RecoveryCodeGenerator::class,
            \Spider\Security\Auth\Mfa\TotpProvider::class,
            \Spider\Security\Auth\Mfa\TotpSecretRepositoryInterface::class,
            // Compliance
            \Spider\Compliance\FieldEncrypter::class,
            \Spider\Compliance\Pii::class,
            \Spider\Compliance\Consent\ConsentLoggerInterface::class,
            \Spider\Compliance\Consent\DatabaseConsentLogger::class,
            \Spider\Compliance\Erasure\ErasureRegistry::class,
            \Spider\Compliance\Erasure\ErasureRegistryInterface::class,
            \Spider\Compliance\Retention\FixedTtlRetentionPolicy::class,
            \Spider\Compliance\Retention\RetentionPolicyInterface::class,
        ];
    }

    /** @return iterable<string, array{class-string}> */
    public static function listedSymbols(): iterable
    {
        foreach (self::experimentalSymbols() as $className) {
            yield $className => [$className];
        }
    }

    #[DataProvider('listedSymbols')]
    public function test_a_listed_symbol_is_marked_experimental(string $className): void
    {
        self::assertTrue(
            self::isMarkedExperimental($className),
            "{$className} is on the experimental list but its class doc-comment has no @experimental tag.",
        );
    }

    public function test_the_list_names_each_symbol_once(): void
    {
        $symbols = self::experimentalSymbols();

        self::assertCount(42, $symbols);
        self::assertSame($symbols, array_values(array_unique($symbols)));
    }

    public function test_no_other_symbol_under_spider_is_marked_experimental(): void
    {
        $listed = array_flip(self::experimentalSymbols());
        $unlisted = [];
        $checked = 0;

        foreach (self::discoverSymbols() as $className) {
            $checked++;
            if (!isset($listed[$className]) && self::isMarkedExperimental($className)) {
                $unlisted[] = $className;
            }
        }

        self::assertGreaterThan(count($listed), $checked);
        self::assertSame([], $unlisted, 'Marked @experimental but missing from the experimental list: ' . implode(', ', $unlisted));
    }

    /** @param class-string $className */
    private static function isMarkedExperimental(string $className): bool
    {
        $docComment = (new \ReflectionClass($className))->getDocComment();

        return $docComment !== false && preg_match('#^\s*(?:/\*\*|\*)?\s*@experimental\b#m', $docComment) === 1;
    }

    /** @return list<class-string> Every class, interface, enum and trait declared under Spider/. */
    private static function discoverSymbols(): array
    {
        $root = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Spider';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        $symbols = [];
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1, -strlen('.php'));
            $segments = explode('/', strtr($relative, '\\', '/'));
            // Migration files are named after their timestamp and return an
            // anonymous class, so they never form a loadable class name.
            if (preg_grep('/^[A-Za-z_][A-Za-z0-9_]*$/', $segments, PREG_GREP_INVERT) !== []) {
                continue;
            }
            $className = 'Spider\\' . implode('\\', $segments);
            if (class_exists($className) || interface_exists($className) || trait_exists($className) || enum_exists($className)) {
                $symbols[] = $className;
            }
        }
        sort($symbols);

        return $symbols;
    }
}
