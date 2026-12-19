<?php

namespace Statamic\Http\Controllers\CP\Auth;

use Illuminate\Events\NullDispatcher;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Statamic\Events\ImpersonationEnded;
use Statamic\Facades\User;
use Statamic\Http\Controllers\Controller;
use Statamic\Http\Middleware\CP\AuthenticateSession;

class ImpersonationController extends Controller
{
    public function __construct()
    {
        $this->middleware(AuthenticateSession::class);
    }

    public function stop()
    {
        if ($originalUserId = session()->pull('statamic_impersonated_by')) {
            $elevatedAt = session()->pull('statamic_impersonator_elevated_session');

            $guard = Auth::guard();

            $dispatcher = $guard->getDispatcher();

            if ($dispatcher) {
                $guard->setDispatcher(new NullDispatcher($dispatcher));
            }

            $impersonatedUser = User::current();
            $originalUser = User::find($originalUserId);

            if ($originalUser) {
                $guard->login($originalUser);

                if ($elevatedAt) {
                    session()->put('statamic_elevated_session', $elevatedAt);
                }
            }

            if ($dispatcher) {
                $guard->setDispatcher($dispatcher);
            }

            ImpersonationEnded::dispatch($originalUser, $impersonatedUser);
        }

        return Inertia::location(route('statamic.cp.users.index'));
    }
}
