<?php

namespace Statamic\Licensing;

use Statamic\Statamic;
use Statamic\Support\Arr;

use function Statamic\trans;

class StatamicLicense extends License
{
    public function pro()
    {
        return Statamic::pro();
    }

    public function version()
    {
        return Statamic::version();
    }

    public function versionLimit()
    {
        return $this->response['version_limit'] ?? null;
    }

    public function supportedUntil()
    {
        return $this->response['supported_until'] ?? null;
    }

    public function needsRenewal()
    {
        return Arr::get($this->response, 'reason') === 'outside_license_range';
    }

    public function invalidReason()
    {
        if (Arr::get($this->response, 'reason') === 'outside_license_range') {
            [$start, $end] = $this->response['range'];

            return trans('statamic::messages.licensing_error_outside_license_range', compact('start', 'end'));
        }

        return parent::invalidReason();
    }
}
