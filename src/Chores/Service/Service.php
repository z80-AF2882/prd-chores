<?php

namespace Chores\Service;

use Chores\Util\ApplicationContext;

readonly class Service
{

    public function __construct(
        protected ApplicationContext $context
    )
    {
    }
}