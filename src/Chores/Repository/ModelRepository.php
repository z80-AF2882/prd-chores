<?php

namespace Chores\Repository;

use Chores\Model\BriefReference;
use Chores\Util\ApplicationContext;

/**
 * @template MODEL
 */
class ModelRepository extends Repository
{
    /** @var class-string<MODEL> */
    protected final string $modelClass;

    /**
     * @param ApplicationContext $context
     * @param class-string<MODEL> $modelClass
     */
    public function __construct(ApplicationContext $context, string $modelClass)
    {
        parent::__construct($context);
        $this->modelClass = $modelClass;
    }

    /**
     * @param array<string, mixed> $row
     * @return BriefReference<MODEL>
     */
    public function mapToBriefReference(array $row): BriefReference
    {
        if ($this->context->isDev()) {
            self::checkMapClass($row, BriefReference::class);
        }
        return new BriefReference(
            modelClass: $this->modelClass,
            id: (int)$row['id'],
            name: $row['name'],
        );
    }


}