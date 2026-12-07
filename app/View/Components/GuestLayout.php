<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    public function __construct(
        public string $cardTitle = 'Masuk ke Ruang Kerja',
        public string $cardSubtitle = 'Setiap akun pengampu hanya mengakses dan mengelola daftar risiko unitnya sendiri.',
    ) {
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
