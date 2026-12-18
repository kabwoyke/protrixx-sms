<?php

declare(strict_types=1);

namespace App\Livewire\Platform;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    public function render(): View
    {
        return view('livewire.platform.home')->title(__('ui.nav.home'));
    }
}
