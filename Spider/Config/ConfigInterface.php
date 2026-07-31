<?php

namespace Spider\Config;

/**
 * Read access to application configuration values.
 */
interface ConfigInterface
{
    /**
     * @param string $key
     * @return mixed
     * @throws \InvalidArgumentException When the key is not defined.
     */
    public function get($key);

    /**
     * @param string $key
     * @return bool
     */
    public function has($key);
}
