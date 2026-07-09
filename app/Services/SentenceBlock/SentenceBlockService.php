<?php

namespace App\Services\SentenceBlock;

class SentenceBlockService
{
    public function __construct(
        private readonly SentenceBlockMapper $mapper,
        private readonly SentenceBlockValidator $validator,
    ) {
    }

    public function format(array $data, int|string|null $id = null): array
    {
        $block = $this->mapper->toCanonical($data, $id);
        $this->validator->validate($block);

        return $block;
    }
}
