<?php

namespace Statamic\Http\Controllers;

use Statamic\Exceptions\NotFoundHttpException;
use Statamic\Licensing\Radio;

class PhoneHomeController
{
    public function __invoke(Radio $radio, $token)
    {
        if (! password_verify(config('statamic.system.license_key'), base64_decode($token))) {
            throw new NotFoundHttpException;
        }

        $radio->forcePing();

        return response()->json(['success' => true]);
    }
}
