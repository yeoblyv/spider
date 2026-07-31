<?php

namespace Spider\Http;

/**
 * Read model for the incoming HTTP request.
 */
interface RequestInterface
{
    /** @return string HTTP method (uppercase). */
    public function getMethod();

    /** @return string URI path without the query string. */
    public function getPath();

    /** @return array Query string parameters. */
    public function getQueryParams();
}
