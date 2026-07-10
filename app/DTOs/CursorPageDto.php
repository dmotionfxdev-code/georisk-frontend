<?php

namespace App\DTOs;

/**
 * The one generic list envelope for every cursor-paginated GeoRisk endpoint
 * (Wave 0 spec §6, decision) — {data, next_cursor, has_more}. DataTable
 * treats cursor/hasMore as opaque; this DTO mirrors that same discipline
 * rather than inventing a bespoke *ListDto per resource.
 *
 * @template TItem
 */
final readonly class CursorPageDto
{
    /**
     * @param  list<TItem>  $data
     */
    public function __construct(
        public array $data,
        public ?string $nextCursor,
        public bool $hasMore,
    ) {
    }

    /**
     * @param  callable(array): TItem  $itemFromArray
     */
    public static function fromArray(array $response, callable $itemFromArray): self
    {
        return new self(
            data: array_map($itemFromArray, $response['data'] ?? []),
            nextCursor: $response['next_cursor'] ?? null,
            hasMore: (bool) ($response['has_more'] ?? false),
        );
    }
}
