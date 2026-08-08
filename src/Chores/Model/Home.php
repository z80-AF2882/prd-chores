<?php

namespace Chores\Model;

use DateTime;

readonly class Home
{
    public function __construct(
        public ?int      $id = null,
        public ?string   $key = null,
        public ?string   $name = null,
        public ?string   $description = null,
        /** @var array<int, string> */
        public ?array    $tags = null,
        public ?DateTime $created_at = null,
        public ?int      $created_by_id = null,
        public ?string   $created_by_name = null
    )
    {
    }
}