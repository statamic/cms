<?php

namespace Statamic\Actions;

use Illuminate\Events\NullDispatcher;
use Illuminate\Support\Facades\Auth;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Events\ImpersonationStarted;
use Statamic\Facades\CP\Toast;
use Statamic\Facades\User;

use function Statamic\trans as __;

class Impersonate extends Action
{
    public $icon = 'mask';

    public static function title()
    {
        return __('Start Impersonating');
    }

    public function visibleTo($item)
    {
        if (! ($item instanceof UserContract && $item->id() != User::current()->id())) {
            return false;
        }

        return $this->authorize(User::current(), $item);
    }

    public function visibleToBulk($items)
    {
        return false;
    }

    public function authorize($authed, $user)
    {
        if (! config('statamic.users.impersonate.enabled', true) || session()->get('statamic_impersonated_by')) {
            return false;
        }

        return $authed->can('impersonate', $user);
    }

    public function run($users, $values)
    {
        $guard = Auth::guard();

        $dispatcher = $guard->getDispatcher();

        if ($dispatcher) {
            $guard->setDispatcher(new NullDispatcher($dispatcher));
        }

        try {
            $impersonator = $guard->user();
            $impersonated = $users->first();
            $elevatedAt = session()->get('statamic_elevated_session');

            $guard->login($users->first());
            session()->put('statamic_impersonated_by', $impersonator->getKey());
            session()->forget('statamic_elevated_session');

            if ($elevatedAt) {
                session()->put('statamic_impersonator_elevated_session', $elevatedAt);
            }
            Toast::success(__('You are now impersonating').' '.($impersonated->name() ?? $impersonated->email()));

            ImpersonationStarted::dispatch($impersonator, $impersonated);
        } finally {
            if ($dispatcher) {
                $guard->setDispatcher($dispatcher);
            }
        }
    }

    public function redirect($users, $values)
    {
        if ($url = config('statamic.users.impersonate.redirect')) {
            return $url;
        }

        return $users->first()->can('access cp') ? cp_route('index') : '/';
    }

    public function triggersFullPageRefresh(): bool
    {
        return true;
    }

    public function confirmationText()
    {
        /** @translation */
        return 'statamic::messages.impersonate_action_confirmation';
    }

    public function buttonText()
    {
        /** @translation */
        return 'Confirm';
    }

    public function bypassesDirtyWarning(): bool
    {
        return true;
    }

    public function requiresElevatedSession(): bool
    {
        return true;
    }
}
