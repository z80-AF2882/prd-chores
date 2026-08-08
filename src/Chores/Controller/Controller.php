<?php

namespace Chores\Controller;

use Chores\Bean\AuthBean;
use Chores\Util\ApplicationContext;

readonly class Controller
{

    protected AuthBean $auth;

    public function __construct(
        protected ApplicationContext $context
    )
    {
        $this->auth = $this->context->get(AuthBean::class);
    }

}