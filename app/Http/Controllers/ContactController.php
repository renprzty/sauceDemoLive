<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContact;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function __invoke(StoreContact $request): RedirectResponse
    {
        ContactMessage::create($request->safe()->only(['name', 'email', 'message']));

        $request->session()->forget('contact_started');

        return redirect('/#contact')->with('sent', 'Your message has been received. Thank you for getting in touch.');
    }
}
