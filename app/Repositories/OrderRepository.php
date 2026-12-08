<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Concept 2: Repository Pattern.
 * Order-മായി ബന്ധപ്പെട്ട queries എല്ലാം ഇവിടെ. Service-ന് Eloquent അറിയേണ്ട.
 */
interface OrderRepository
{
    public function create(array $data): Order;

    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function paginateAll(int $perPage = 15): LengthAwarePaginator;
}
