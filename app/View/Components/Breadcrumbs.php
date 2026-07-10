<?php

namespace App\View\Components;

use App\Support\Breadcrumb;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Presentational only. Pages build their own `list<Breadcrumb>` and pass
 * it down explicitly — nothing here infers a trail from the current
 * route, which would silently break the moment a route is renamed.
 */
class Breadcrumbs extends Component
{
    /** @param  list<Breadcrumb>  $items */
    public function __construct(public array $items = [])
    {
    }

    public function render(): View
    {
        return view('components.breadcrumbs');
    }
}
