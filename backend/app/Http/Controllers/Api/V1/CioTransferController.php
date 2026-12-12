<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\DecideCioTransferRequest;
use App\Http\Requests\Organization\RecoverCioTransferRequest;
use App\Http\Requests\Organization\RespondCioTransferRequest;
use App\Http\Requests\Organization\StoreCioTransferRequest;
use App\Http\Resources\CioTransferResource;
use App\Models\CioTransferRequest;
use App\Models\Organization;
use App\Services\CioTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CioTransferController extends Controller
{
    public function mine(Request $request, CioTransferService $transfers): AnonymousResourceCollection
    {
        $this->authorize('viewAnyMine', CioTransferRequest::class);

        return CioTransferResource::collection($transfers->mine($request->user()));
    }

    public function store(
        StoreCioTransferRequest $request,
        Organization $organization,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('create', [CioTransferRequest::class, $organization]);

        $transfer = $transfers->start(
            $request->user(),
            $organization,
            $request->validated('candidate_email'),
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new CioTransferResource($transfer),
        ], 201);
    }

    public function accept(
        Request $request,
        CioTransferRequest $transfer,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('respond', $transfer);

        $updated = $transfers->respond($request->user(), $transfer, true);

        return response()->json([
            'data' => new CioTransferResource($updated),
        ]);
    }

    public function decline(
        RespondCioTransferRequest $request,
        CioTransferRequest $transfer,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('respond', $transfer);

        $updated = $transfers->respond(
            $request->user(),
            $transfer,
            false,
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new CioTransferResource($updated),
        ]);
    }

    public function adminIndex(CioTransferService $transfers): AnonymousResourceCollection
    {
        $this->authorize('review', CioTransferRequest::class);

        return CioTransferResource::collection($transfers->adminIndex());
    }

    public function recoveryOrganizations(CioTransferService $transfers): JsonResponse
    {
        $this->authorize('recover', CioTransferRequest::class);

        return response()->json([
            'data' => $transfers->recoveryOrganizations()->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'name' => $organization->name,
                'status' => $organization->status,
                'current_cio' => $organization->cio?->name,
            ])->values(),
        ]);
    }

    public function recover(
        RecoverCioTransferRequest $request,
        Organization $organization,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('recover', CioTransferRequest::class);

        $transfer = $transfers->startRecovery(
            $request->user(),
            $organization,
            $request->validated('candidate_email'),
            $request->validated('recovery_reason'),
            $request->validated('verification_notes'),
        );

        return response()->json([
            'data' => new CioTransferResource($transfer),
        ], 201);
    }

    public function approve(
        DecideCioTransferRequest $request,
        CioTransferRequest $transfer,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('review', CioTransferRequest::class);

        $updated = $transfers->decide(
            $request->user(),
            $transfer,
            true,
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new CioTransferResource($updated),
        ]);
    }

    public function reject(
        DecideCioTransferRequest $request,
        CioTransferRequest $transfer,
        CioTransferService $transfers,
    ): JsonResponse {
        $this->authorize('review', CioTransferRequest::class);

        $updated = $transfers->decide(
            $request->user(),
            $transfer,
            false,
            $request->validated('reason'),
        );

        return response()->json([
            'data' => new CioTransferResource($updated),
        ]);
    }
}
