<?php

namespace Modules\Timesheets\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AssetController
{
    public function __invoke(string $file): BinaryFileResponse
    {
        $assets = [
            'timesheets.css' => ['css/timesheets.css', 'text/css; charset=UTF-8'],
            'timesheets.js' => ['js/timesheets.js', 'text/javascript; charset=UTF-8'],
        ];
        abort_unless(isset($assets[$file]), 404);
        [$path, $type] = $assets[$file];

        return response()->file(dirname(__DIR__, 2).'/Resources/assets/'.$path, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ])->setAutoEtag();
    }
}
