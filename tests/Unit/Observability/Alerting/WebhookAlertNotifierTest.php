<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Alerting;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Observability\Alerting\WebhookAlertNotifier;

final class WebhookAlertNotifierTest extends TestCase
{
    /** @return array{0: WebhookAlertNotifier, 1: \ArrayObject<int, array{0: string, 1: string}>} */
    private function notifier(): array
    {
        /** @var \ArrayObject<int, array{0: string, 1: string}> $sent */
        $sent = new \ArrayObject();
        $notifier = new WebhookAlertNotifier('https://hooks.example.test/secret', transport: static function (string $url, string $payload) use ($sent): void {
            $sent[] = [$url, $payload];
        });

        return [$notifier, $sent];
    }

    public function test_the_payload_is_slack_compatible_json(): void
    {
        [$notifier, $sent] = $this->notifier();

        $notifier->alert('Login throttle lockout', AlertSeverity::Warning, ['attempts' => 4]);

        self::assertCount(1, $sent);
        self::assertSame('https://hooks.example.test/secret', $sent[0][0]);
        self::assertSame(['text' => '[Warning] Login throttle lockout', 'context' => ['attempts' => 4]], json_decode($sent[0][1], true));
    }

    public function test_chat_markup_is_escaped_in_the_text_and_the_context(): void
    {
        [$notifier, $sent] = $this->notifier();

        $notifier->alert('Mention <!channel> & <https://evil.test|link>', AlertSeverity::Critical, ['note' => '<@U123>', 'nested' => ['x' => 'a>b']]);

        $payload = json_decode($sent[0][1], true);
        self::assertSame('[Critical] Mention &lt;!channel&gt; &amp; &lt;https://evil.test|link&gt;', $payload['text']);
        self::assertSame('&lt;@U123&gt;', $payload['context']['note']);
        self::assertSame('a&gt;b', $payload['context']['nested']['x']);
    }
}
