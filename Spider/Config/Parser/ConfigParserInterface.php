<?php

namespace Spider\Config\Parser;

/**
 * Parses a configuration file format into an associative array.
 */
interface ConfigParserInterface
{
    /**
     * Whether this parser handles the given file (typically by extension).
     *
     * @param string $filePath
     * @return bool
     */
    public function supports($filePath);

    /**
     * @param string $filePath
     * @return array
     * @throws \RuntimeException On read or syntax errors.
     */
    public function parse($filePath);
}
