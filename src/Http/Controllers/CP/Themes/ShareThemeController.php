<?php

namespace Statamic\Http\Controllers\CP\Themes;

use Facades\Statamic\Marketplace\Client;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Statamic\Http\Controllers\CP\CpController;

use function Statamic\trans as __;

class ShareThemeController extends CpController
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'colors' => 'required|array',
            'darkColors' => 'required|array',
        ]);

        $url = Client::requestEndpoint('cp-themes');

        try {
            $response = Http::post($url, [
                'name' => $request->name,
                'colors' => $request->colors,
                'darkColors' => $request->darkColors,
            ]);
        } catch (ConnectionException) {
            abort(502, __('statamic::messages.theme_share_failed'));
        }

        if ($response->unprocessableEntity() && $response->json('message')) {
            return response()->json([
                'message' => $response->json('message'),
                'errors' => $response->json('errors', []),
            ], 422);
        }

        if ($response->failed() || ! $response->json('url')) {
            abort(502, __('statamic::messages.theme_share_failed'));
        }

        return $response->json();
    }
}
