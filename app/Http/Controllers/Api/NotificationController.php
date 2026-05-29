<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notification\DTOs\CreateNotificationDTO;
use App\Domain\Notification\Exceptions\InvalidNotificationTypeException;
use App\Domain\Notification\Exceptions\RateLimitExceededException;
use App\Domain\Notification\Services\NotificationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function __construct(
        protected readonly NotificationService $service
    ) {}

    /**
     * Store a newly created notification in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'type' => 'required|string',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            // Build the DTO
            $dto = CreateNotificationDTO::fromArray($validator->validated());

            // Create notification and trigger asynchronous dispatch
            $notification = $this->service->createNotification($dto);

            return response()->json([
                'success' => true,
                'message' => 'Notification queued successfully.',
                'data' => $notification
            ], Response::HTTP_CREATED);

        } catch (InvalidNotificationTypeException $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);

        } catch (RateLimitExceededException $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], Response::HTTP_TOO_MANY_REQUESTS);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Notification creation failed: " . $e->getMessage(), [
                'exception' => $e
            ]);
            return response()->json([
                'error' => 'An internal server error occurred while processing the notification.'
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
