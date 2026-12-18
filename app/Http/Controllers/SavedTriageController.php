<?php

namespace App\Http\Controllers;

use App\Models\QaDefect;
use App\Support\QaTargetEnvironments;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SavedTriageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $severity = $request->string('severity')->toString();
        $ownership = $request->string('ownership')->toString();
        $status = $request->string('status')->toString();
        $environment = $request->string('environment')->toString();

        $query = QaDefect::query()->latest('updated_at')->latest('id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $like = '%'.$search.'%';
                $builder
                    ->where('code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('url', 'like', $like)
                    ->orWhere('root_cause', 'like', $like)
                    ->orWhere('recommended_fix', 'like', $like);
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

        if (in_array($status, QaDefect::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if (QaTargetEnvironments::isValid($environment)) {
            $query->where('environment', $environment);
        } else {
            $environment = '';
        }

        $triages = $query->get();
        $allTriages = QaDefect::query()->get();

        $counts = [
            'total' => $allTriages->count(),
            'critical' => $allTriages->where('severity', 'Critical')->where('status', '!=', 'Verified Closed')->count(),
            'major' => $allTriages->where('severity', 'Major')->where('status', '!=', 'Verified Closed')->count(),
            'minor' => $allTriages->where('severity', 'Minor')->where('status', '!=', 'Verified Closed')->count(),
            'closed' => $allTriages->where('status', 'Verified Closed')->count(),
        ];

        return view('triages.index', [
            'triages' => $triages,
            'counts' => $counts,
            'filters' => [
                'q' => $search,
                'severity' => $severity,
                'ownership' => $ownership,
                'status' => $status,
                'environment' => $environment,
            ],
        ]);
    }
}
