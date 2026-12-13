<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\DecideOrganizationApplicationRequest;
use App\Http\Requests\Organization\StoreOrganizationApplicationRequest;
use App\Http\Resources\OrganizationApplicationResource;
use App\Models\OrganizationApplication;
use App\Services\OrganizationApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrganizationApplicationController extends Controller
{
    public function store(
        StoreOrganizationApplicationRequest $request,
        OrganizationApplicationService $applications,
    ): JsonResponse {
        $application = $applications->submit($request->validated(), $request->user());

        return response()->json([
            'data' => new OrganizationApplicationResource($application->load('identityKey')),
        ], 201);
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAnyMine', OrganizationApplication::class);

        return OrganizationApplicationResource::collection(
            OrganizationApplication::query()
                ->where('applicant_user_id', $request->user()->id)
                ->with('identityKey')
                ->latest('id')
                ->paginate(20),
        );
    }

    public function adminIndex(): JsonResponse
    {
        $this->authorize('viewAny', OrganizationApplication::class);

        $applications = OrganizationApplication::query()
            ->latest('id')
            ->paginate(20, [
                'id',
                'name',
                'type',
                'status',
                'category',
                'created_at',
            ]);

        return response()->json([
            'data' => $applications->items(),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
            ],
        ]);
    }

    public function adminShow(OrganizationApplication $application): OrganizationApplicationResource
    {
        $this->authorize('review', $application);

        return new OrganizationApplicationResource($application->load('identityKey'));
    }

    public function approve(
        DecideOrganizationApplicationRequest $request,
        OrganizationApplication $application,
        OrganizationApplicationService $applications,
    ): JsonResponse {
        $updated = $applications->decide(
            $application,
            $request->user(),
            OrganizationApplication::STATUS_APPROVED,
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new OrganizationApplicationResource($updated),
        ]);
    }

    public function reject(
        DecideOrganizationApplicationRequest $request,
        OrganizationApplication $application,
        OrganizationApplicationService $applications,
    ): JsonResponse {
        $updated = $applications->decide(
            $application,
            $request->user(),
            OrganizationApplication::STATUS_REJECTED,
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new OrganizationApplicationResource($updated),
        ]);
    }
}
