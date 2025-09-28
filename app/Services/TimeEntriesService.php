<?php
namespace App\Services;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\TimeEntries;
use Carbon\Carbon;
use App\Services\AuditTrailService;

class TimeEntriesService
{
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected ScheduleRepository $scheduleRepository;

    public function __construct(TimeEntriesRepository $timeEntriesRepository, AuditTrailService $auditTrailService, ScheduleRepository $scheduleRepository)
    {
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->scheduleRepository = $scheduleRepository;
    }

    /**
     * Get all time entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllTimeEntries(array $params = []): LengthAwarePaginator
    {

        // Convert string boolean values to actual booleans
        if (isset($params['is_remote'])) {
            $params['is_remote'] = filter_var($params['is_remote'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_traverse'])) {
            $params['is_traverse'] = filter_var($params['is_traverse'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['on_leave'])) {
            $params['on_leave'] = filter_var($params['on_leave'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['with_dtr_correction'])) {
            $params['with_dtr_correction'] = filter_var($params['with_dtr_correction'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        $validator = Validator::make($params, [
            'time_in' => 'nullable|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'schedule_id' => 'nullable|integer|exists:schedules,id',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s',
            'on_leave' => 'nullable|boolean',
            'is_remote' => 'nullable|boolean',
            'with_dtr_corrected' => 'nullable|boolean',
            'is_traverse' => 'nullable|boolean',
            'leave_type' => 'nullable|string',
            'with_dtr_correction' => 'nullable|boolean',
            'source' => 'nullable|string',
            'status' => 'nullable|string',
            'employee_id' => 'nullable|string',
            // 'is_active' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->timeEntriesRepository->getFilteredTimeEntries($filters, $limit, $page);
    }

    /**
     * Process and sanitize filter parameters
     *
     * @param array $params
     * @return array
     */
    protected function processFilters(array $params): array
    {
        $filters = [];
        foreach ($params as $key => $value) {
            if (in_array($key, ['time_in', 'time_out', 'break_in', 'break_out']) && $value) {
                $filters[$key] = Carbon::createFromFormat('Y-m-d H:i:s', $value);
            } elseif (in_array($key, ['on_leave', 'with_dtr_correction', 'is_traverse', 'is_remote']) && $value !== null) {
                $filters[$key] = (bool)$value;
            } elseif (in_array($key, ['shift_id', 'schedule_id', 'employee_id']) && $value) {
                $filters[$key] = $value;
            } elseif (in_array($key, ['leave_type', 'source', 'status']) && $value) {
                $filters[$key] = (string)$value;
            }
        }
        return $filters;
    }

    /**
     * Find a time entry by its ID
     *
     * @param int $id
     * @return TimeEntries|null
     */
    public function findTimeEntryById(int $id): ?TimeEntries
    {
        return $this->timeEntriesRepository->findTimeEntryById($id);
    }

    /**
     * Create a new time entry
     *
     * @param array $data
     * @return TimeEntries
     * @throws InvalidArgumentException
     */
    public function createTimeEntry(array $data): TimeEntries
    {
        // Validate input data
        $validator = Validator::make($data, [
            'time_in' => 'required|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s|after:time_in',
            'schedule_id' => 'nullable|integer|exists:schedules,id',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s|after:break_in',
            'on_leave' => 'nullable|boolean',
            'leave_type' => 'nullable|string|max:255',
            'with_dtr_correction' => 'nullable|boolean',
            'source' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255',
            'employee_id' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Get schedule for the employee and date
        $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn(
            $data['employee_id'], 
            Carbon::parse($data['time_in'])->toDateString()
        );

        // Debug logging
        \Log::info('Found schedule:', [
            'employee_id' => $data['employee_id'],
            'time_in' => $data['time_in'],
            'schedule' => $schedule ? $schedule->toArray() : null
        ]);

        // Set schedule_id from found schedule
        if ($schedule) {
            $data['schedule_id'] = $schedule->id;
        }

        // Create time entry
        $timeEntry = $this->timeEntriesRepository->createTimeEntry($data);

        // Log audit trail
        $this->auditTrailService->log(
            'created',
            'time_entry',
            'Created time entry with ID: ' . $timeEntry->id,
            null,
            $timeEntry->toArray()
        );

        return $timeEntry;
    }

    /**
     * Update an existing time entry
     *
     * @param int $id
     * @param array $data
     * @return TimeEntries|null
     * @throws InvalidArgumentException
     */
    public function updateTimeEntry(int $id, array $data): ?TimeEntries
    {
        $validator = Validator::make($data, [
            'time_in' => 'sometimes|required|date_format:Y-m-d H:i:s',
            'time_out' => 'sometimes|nullable|date_format:Y-m-d H:i:s|after:time_in',
            // 'shift_id' => 'sometimes|nullable|integer|exists:shifts,id',
            'schedule_id' => 'sometimes|required|integer|exists:schedules,id',
            'break_in' => 'sometimes|nullable|date_format:H:i:s',
            'break_out' => 'sometimes|nullable|date_format:H:i:s|after:break_in',
            'on_leave' => 'sometimes|nullable|boolean',
            'leave_type' => 'sometimes|nullable|string|max:255',
            'with_dtr_correction' => 'sometimes|nullable|boolean',
            'source' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|nullable|string|max:255',
            'employee_id' => 'sometimes|required|string|max:50',
            'accomplishment_report' => 'sometimes|nullable|string',
            // 'is_active' => 'sometimes|nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldTimeEntry = $this->timeEntriesRepository->findTimeEntryById($id);
        if (!$oldTimeEntry) {
            throw new InvalidArgumentException('Time entry not found');
        }

        $updatedTimeEntry = $this->timeEntriesRepository->updateTimeEntry($id, $data);
        $this->auditTrailService->log(
            'updated',
            'time_entry',
            'Updated time entry with ID: ' . $id,
            // 'Updated time entry: ' . $id,
            $oldTimeEntry->toArray(),
            $updatedTimeEntry ? $updatedTimeEntry->toArray() : null
        );

        return $updatedTimeEntry;
    }
    /**
     * Delete a time entry by its ID
     *
     * @param int $id
     * @return bool
     * @throws InvalidArgumentException
     */
    public function deleteTimeEntry(int $id): bool
    {
        $oldTimeEntry = $this->timeEntriesRepository->findTimeEntryById($id);
        if (!$oldTimeEntry) {
            throw new InvalidArgumentException('Time entry not found');
        }

        $result = $this->timeEntriesRepository->deleteTimeEntry($id);
        if ($result) {
            $this->auditTrailService->log(
                'deleted',
                'time_entry',
                'Deleted time entry with ID: ' . $id,
                // 'Deleted time entry: ' . $id,
                $oldTimeEntry->toArray(),
                null
            );
        }
        return $result;
    }

}
