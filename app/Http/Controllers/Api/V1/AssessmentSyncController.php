<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Assessment\Actions\SaveResults;
use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\GridData;
use App\Domain\Assessment\Models\Assessment;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The mark grid's two calls, made with the signed-in session (CSRF protected): no token is kept in
 * the browser.
 */
final class AssessmentSyncController extends Controller
{
    public function show(AssessmentAccess $access, GridData $grid, string $assessment): JsonResponse
    {
        // The token lets a page that outlived its session renewal send again.
        return response()->json(['data' => $grid->for($this->find($access, $assessment)), 'csrf' => csrf_token()]);
    }

    public function store(Request $request, AssessmentAccess $access, SaveResults $save, string $assessment): JsonResponse
    {
        $found = $this->find($access, $assessment);
        $outcomes = $save->handle($found, $request->all());

        return response()->json(['data' => ['results' => $outcomes, 'status' => $found->refresh()->status->value]]);
    }

    private function find(AssessmentAccess $access, string $id): Assessment
    {
        return $access->assessments()->whereKey($id)->firstOrFail();
    }
}
