<?php

namespace Chores\Model;

/**
 * @template T
 *
 */
readonly class BriefReference
{

    public function __construct(
        /** @var class-string<T> */
        public string  $modelClass,
        public int    $id,
        public string $name,
    )
    {
    }
}