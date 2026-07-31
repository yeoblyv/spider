<?php

declare(strict_types=1);

namespace Spider\Log;

/**
 * PSR-3 style logging contract. Union types are avoided in signatures to keep
 * the interface usable on PHP versions before 8.0.
 */
interface LoggerInterface
{
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function emergency($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function alert($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function critical($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function error($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function warning($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function notice($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function info($message, array $context = []): void;
    /**
     * @param string|\Stringable    $message
     * @param array<string, mixed> $context
     */
    public function debug($message, array $context = []): void;

    /**
     * @param string             $level   One of the LogLevel::* constants.
     * @param string|\Stringable $message
     * @param array<string, mixed> $context
     */
    public function log($level, $message, array $context = []): void;
}
