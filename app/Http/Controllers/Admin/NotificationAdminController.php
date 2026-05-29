<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Notification\Services\NotificationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class NotificationAdminController extends Controller
{
    public function __construct(
        protected readonly NotificationService $service
    ) {}

    /**
     * Get summary statistics of notifications.
     */
    public function summary(): JsonResponse
    {
        $stats = $this->service->getSummaryStats();

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get recent notifications.
     */
    public function recent(Request $request): JsonResponse
    {
        $limit = $request->query('limit', 50);
        $recent = $this->service->getRecentNotifications((int) $limit);

        return response()->json([
            'success' => true,
            'data' => $recent
        ]);
    }

    /**
     * Bulk resend notifications.
     */
    public function bulkResend(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $result = $this->service->bulkResend($request->input('ids'));

        return response()->json($result);
    }

    /**
     * Bulk delete notifications.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $result = $this->service->bulkDelete($request->input('ids'));

        return response()->json($result);
    }
}
