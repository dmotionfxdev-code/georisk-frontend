<?php

namespace App\Support;

/**
 * A single breadcrumb entry — {@see resources/views/components/breadcrumbs.blade.php}.
 * Plain value object; pages build a `list<Breadcrumb>` and pass it down,
 * nothing computes breadcrumbs implicitly from the current route.
 */
final readonly class Breadcrumb
{
    public function __construct(
        public string $label,
        public ?string $url = null,
    ) {
    }
}
