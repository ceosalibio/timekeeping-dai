<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TimeEntriesService;
use App\Traits\APIResponse;

class TimeEntriesController extends Controller
{
    use APIResponse;
    protected TimeEntriesService $timeEntriesService;

    /**
     * Constructor for TimeEntriesController
     * Injects TimeEntriesService dependency for handling time entry-related operations
     * 
     * @param TimeEntriesService $timeEntriesService Service class for time entry operations
     */
    public function __construct(TimeEntriesService $timeEntriesService)
    {
        $this->timeEntriesService = $timeEntriesService;
    }

    /**
     * Retrieves all time entries from the database with filters
     * GET /api/v1/time_entries?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered time entries
     */
    public function index(Request $request)
    {
        try {
            $timeEntries = $this->timeEntriesService->getAllTimeEntries($request->all());
            return $this->sendResponse($timeEntries, 'Time entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving time entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific time entry by ID
     * GET /api/v1/time_entries/{id}
     * 
     * @param int $id The ID of the time entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single time entry data
     */
    public function show($id)
    {
        try {
            $timeEntry = $this->timeEntriesService->findTimeEntryById($id);
            if (!$timeEntry) {
                return $this->sendError('Time entry not found', null, 404);
            }
            return $this->sendResponse($timeEntry, 'Time entry retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new time entry
     * POST /api/v1/time_entries
     * 
     * @param Request $request Contains time entry data
     * @return \Illuminate\Http\JsonResponse Created time entry data
     */
    public function store(Request $request)
    {
        try {
            $timeEntry = $this->timeEntriesService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Time entry created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing time entry
     * PUT /api/v1/time_entries/{id}
     * 
     * @param Request $request Contains updated time entry data
     * @param int $id The ID of the time entry to update
     * @return \Illuminate\Http\JsonResponse Updated time entry data
     */
    public function update(Request $request, $id)
    {
        try {
            $timeEntry = $this->timeEntriesService->updateTimeEntry($id, $request->all());
            return $this->sendResponse($timeEntry, 'Time entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a time entry
     * DELETE /api/v1/time_entries/{id}
     * 
     * @param int $id The ID of the time entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy($id)
    {
        try {
            $this->timeEntriesService->deleteTimeEntry($id);
            return $this->sendResponse(null, 'Time entry deleted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error deleting time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
