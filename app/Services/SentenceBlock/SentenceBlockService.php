<?php

namespace App\Services\SentenceBlock;

/**
 * Orchestrates sentence block formatting.
 *
 * Maps raw input data into the canonical sentence_block format
 * via SentenceBlockMapper, then validates the result through
 * SentenceBlockValidator to ensure schema compliance.
 */
class SentenceBlockService
{
    public function __construct(
        private readonly SentenceBlockMapper $mapper,
        private readonly SentenceBlockValidator $validator,
    ) {}

    /**
     * Format raw data into a validated canonical sentence block.
     *
     * @param  array  $data  Raw sentence block data
     * @param  int|string|null  $id  Optional block identifier
     * @return array The validated canonical sentence block payload
     */
    public function format(array $data, int|string|null $id = null): array
    {
        $block = $this->mapper->toCanonical($data, $id);
        $this->validator->validate($block);

        return $block;
    }
}
