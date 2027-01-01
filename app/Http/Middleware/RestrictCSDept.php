<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictCSDept
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if ($user && $user->isCustomerServiceDept()) {
            // Allow only the pages the CS navigation links to: complaints, customer service
            // tickets, WhatsApp inbox, email log, tracking, customer lookup, dashboard, profile.
            // (The nav showed Customer Service / WhatsApp / Emails but this list bounced
            // every click back to Complaints.)
            $allowed = $request->routeIs('complaints.*')
                    || $request->routeIs('crm-tickets.*')
                    || $request->routeIs('whatsapp.*')
                    || $request->routeIs('emails.index')
                    || $request->routeIs('emails.export')
                    || $request->routeIs('export.complaints.*')
                    || $request->routeIs('tracking.*')
                    || $request->routeIs('customer-lookup.*')
                    || $request->routeIs('dashboard')
                    || $request->routeIs('browser.timing')
                    || $request->routeIs('logout')
                    || $request->routeIs('profile*');

            if (!$allowed) {
                return redirect()->route('complaints.index');
            }
        }

        return $next($request);
    }
}
