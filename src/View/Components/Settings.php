<?php

declare(strict_types=1);

namespace Ruvelo\Consent\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-consent::settings />`: a "Cookie settings" button that reopens the
 * dialog, for the footer. Any element with `data-consent-open` does the same.
 */
class Settings extends Component
{
    public function render(): View
    {
        return $this->view('consent::components.settings');
    }
}
