<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class WhatsAppRedirectController extends Controller
{
    /**
     * Old WhatsApp links (mostly in sent emails) now open the CuciNow hub
     * WhatsApp widget on the home page instead of wa.me.
     */
    public function __invoke(): RedirectResponse
    {
        return redirect()->route('home', ['whatsapp' => 1]);
    }
}
