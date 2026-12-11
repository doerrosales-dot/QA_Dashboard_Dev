<?php

namespace App\Http\Controllers;

use App\Models\QaDefect;
use Database\Seeders\QaPilotSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ErrorDiagnosticsController extends Controller
{
    public function index(Request $request): View
    {
        (new QaPilotSeeder)->run();

        $search = trim($request->string('q')->toString());
        $severity = $request->string('severity')->toString();
        $ownership = $request->string('ownership')->toString();
        $environment = $request->string('environment')->toString();

        $query = QaDefect::query()->latest('updated_at')->latest('id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $like = '%'.$search.'%';
                $builder
                    ->where('code', 'like', $like)
                    ->orWhere('business_rule_id', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('url', 'like', $like)
                    ->orWhere('root_cause', 'like', $like)
                    ->orWhere('recommended_fix', 'like', $like)
                    ->orWhere('steps_to_replicate', 'like', $like);
            });
        }

        if (in_array($severity, QaDefect::SEVERITIES, true)) {
            $query->where('severity', $severity);
        } else {
            $severity = '';
        }

        if (in_array($ownership, QaDefect::OWNERSHIPS, true)) {
            $query->where('ownership', $ownership);
        } else {
            $ownership = '';
        }

        if (in_array($environment, ['local', 'dev', 'live'], true)) {
            $query->where('environment', $environment);
        } else {
            $environment = '';
        }

        $defects = $query->get();
        $allActive = QaDefect::query()->where('status', '!=', 'Verified Closed')->get();

        return view('diagnostics.index', [
            'defects' => $defects,
            'activeCount' => $allActive->count(),
            'byOwnership' => [
                'Frontend - PSLite' => $allActive->where('ownership', 'Frontend - PSLite')->count(),
                'Backend / API' => $allActive->where('ownership', 'Backend / API')->count(),
                'Edge / CDN / Nginx' => $allActive->where('ownership', 'Edge / CDN / Nginx')->count(),
            ],
            'filters' => [
                'q' => $search,
                'severity' => $severity,
                'ownership' => $ownership,
                'environment' => $environment,
            ],
        ]);
    }
}
