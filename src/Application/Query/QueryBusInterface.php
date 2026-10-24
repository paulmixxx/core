<?php

declare(strict_types=1);

namespace Paulmixxx\Core\Application\Query;

/**
 * Query Bus interface for dispatching queries.
 * Queries are dispatched synchronously and return results.
 *
 * @template TResult
 */
interface QueryBusInterface
{
    /**
     * Dispatches a query to its handler and returns the result.
     *
     * @param QueryInterface $query The query to dispatch
     *
     * @return mixed The result returned by the query handler
     */
    public function ask(QueryInterface $query): mixed;
}
