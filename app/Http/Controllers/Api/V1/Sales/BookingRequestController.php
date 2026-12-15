<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\ConfirmBookingRequestRequest;
use App\Http\Requests\Api\V1\Sales\IndexBookingRequestsRequest;
use App\Http\Requests\Api\V1\Sales\RejectBookingRequestRequest;
use App\Http\Requests\Api\V1\Sales\SubmitBookingRequestRequest;
use App\Http\Resources\V1\Sales\BookingRequestResource;
use App\Http\Resources\V1\Sales\BookingResource;
use App\Http\Resources\V1\Sales\PublicBookingRequestResource;
use App\Models\BookingRequest;
use App\Repositories\Contracts\BookingRequestRepository;
use App\Repositories\Eloquent\EloquentBookingRepository;
use App\Repositories\Eloquent\EloquentBookingRequestRepository;
use App\Services\Sales\BookingRequestService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Public booking requests: visitors submit, staff list / confirm / reject.
 */
class BookingRequestController extends ApiController
{
    public function __construct(private readonly BookingRequestService $requests) {}

    public function submit(SubmitBookingRequestRequest $request): PublicBookingRequestResource
    {
        $bookingRequest = $this->requests->submit(
            (string) $request->validated('animal_slug'),
            $request->buyer(),
            $request->validated('message'),
        );

        $message = $bookingRequest->wasRecentlyCreated
            ? 'Permintaan booking terkirim. Kami akan menghubungi Anda lewat WhatsApp.'
            : 'Anda sudah mengajukan booking untuk ternak ini. Kami akan segera menghubungi Anda lewat WhatsApp.';

        return PublicBookingRequestResource::make($bookingRequest)->additional(['message' => $message]);
    }

    public function index(IndexBookingRequestsRequest $request, BookingRequestRepository $repository): AnonymousResourceCollection
    {
        return BookingRequestResource::collection($repository->paginateByStatus($request->status()));
    }

    public function confirm(ConfirmBookingRequestRequest $request, BookingRequest $bookingRequest): BookingResource
    {
        $booking = $this->requests->confirm($bookingRequest, $request->bookingData(), $request->user());

        return BookingResource::make($booking->load(EloquentBookingRepository::LIST_RELATIONS))
            ->additional(['message' => 'Permintaan dikonfirmasi. Ternak sekarang berstatus Sudah dipesan.']);
    }

    public function reject(RejectBookingRequestRequest $request, BookingRequest $bookingRequest): BookingRequestResource
    {
        $rejected = $this->requests->reject($bookingRequest, $request->validated('reason'), $request->user());

        return BookingRequestResource::make($rejected->load(EloquentBookingRequestRepository::LIST_RELATIONS))
            ->additional(['message' => 'Permintaan ditolak.']);
    }
}
