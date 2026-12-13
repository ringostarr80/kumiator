<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PersonalData\Contracts\SelfPersonalDataExporterContract;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class PersonalDataController extends Controller
{
    public function __invoke(SelfPersonalDataExporterContract $exporter): Response
    {
        $user = Auth::user() ?? abort(Response::HTTP_UNAUTHORIZED);

        return response($exporter->export($user), Response::HTTP_OK, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="personal-data-' . now()->toDateString() . '.zip"',
            // Die Datei enthält alle Daten der Person, kein Cache soll eine Kopie davon aufheben.
            'Cache-Control' => 'no-store',
        ]);
    }
}
