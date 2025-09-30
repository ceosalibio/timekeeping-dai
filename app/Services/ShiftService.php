<?php
namespace App\Services;

use App\Repositories\ShiftRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Shift;
use App\Services\AuditTrailService;
use Carbon\Carbon;

class ShiftService
{
    protected ShiftRepository $shiftRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(ShiftRepository $shiftRepository, AuditTrailService $auditTrailService)
    {
        $this->shiftRepository = $shiftRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all shifts with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllShifts(array $params = []): LengthAwarePaginator
    {

        if (isset($params['is_remote'])) {
            $params['is_remote'] = filter_var($params['is_remote'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_traverse'])) {
            $params['is_traverse'] = filter_var($params['is_traverse'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_no_break'])) {
            $params['is_no_break'] = filter_var($params['is_no_break'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        $validator = Validator::make($params, [
            'time_in' => 'nullable|date_format:H:i:s',
            'time_out' => 'nullable|date_format:H:i:s',
            'is_no_break' => 'nullable|boolean',
            'is_remote' => 'nullable|boolean',
            'is_traverse' => 'nullable|boolean',
            'max_time_in' => 'nullable|date_format:H:i:s',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s',
            'description' => 'nullable|string',
            'min_working_hours' => 'nullable|numeric',
            'color' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->shiftRepository->getFilteredShifts($filters, $limit, $page);
    }

    /**
     * Process and sanitize filter parameters
     *
     * @param array $params
     * @return array
     */
    private function processFilters(array $params): array
    {
        $allowedFilters = [
            'time_in',
            'time_out',
            'is_no_break',
            'is_remote',
            'is_traverse',
            'max_time_in',
            'break_in',
            'break_out',
            'description',
            'min_working_hours',
            'color'
        ];

        $filters = array_intersect_key($params, array_flip($allowedFilters));

        // Convert boolean strings to actual booleans
        $booleanFields = ['is_no_break', 'is_remote', 'is_traverse'];
        foreach ($booleanFields as $field) {
            if (isset($filters[$field])) {
                $filters[$field] = filter_var($filters[$field], FILTER_VALIDATE_BOOLEAN);
            }
        }

        // Format time inputs
        $timeFields = ['time_in', 'time_out', 'max_time_in', 'break_in', 'break_out'];
        foreach ($timeFields as $field) {
            if (!empty($filters[$field])) {
                $filters[$field] = date('H:i:s', strtotime($filters[$field]));
            }
        }

        return array_filter($filters, fn($value) => $value !== null && $value !== '');
    }

    /**
     * Find a shift by its ID
     *
     * @param int $id
     * @return Shift|null
     */
    public function findShiftById(int $id): ?Shift
    {
        return $this->shiftRepository->findShiftById($id);
    }

    /**
     * Create a new shift
     *
     * @param array $data
     * @return Shift
     * @throws InvalidArgumentException
     */
    public function createShift(array $data): Shift
    {
        $this->validateBusinessRules($data);
        
        if (isset($data['is_no_break']) && $data['is_no_break'] === true) {
            $data['break_in'] = null;
            $data['break_out'] = null;
        }

        $shift = $this->shiftRepository->createShift($data);

        // Log the creation event
         $this->auditTrailService->log(
            'created',
            'Shift',
            'Created a new shift with ID: ' . $shift->id,
            null, // No old values for creation
            $data  // New values are the input data
        );


        return $shift;
    }

    /**
     * Validate business rules for shift data
     *
     * @param array $data
     * @throws InvalidArgumentException
     */
    private function validateBusinessRules(array $data): void
    {
        // Validate shift times
        if (isset($data['time_in'], $data['time_out'])) {
            try {
                // Parse times without date first
                $timeIn = Carbon::parse($data['time_in']);
                $timeOut = Carbon::parse($data['time_out']);
                
                // Set base date for both times
                $baseDate = Carbon::today();
                $timeIn->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                $timeOut->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                
                // Add a day to time_out if it's before time_in (overnight shift)
                if ($timeOut->format('H:i') <= $timeIn->format('H:i')) {
                    $timeOut->addDay();
                }

                // Calculate duration
                $durationInHours = $timeIn->diffInHours($timeOut);

                // Debug logging
                \Log::info('Shift time validation:', [
                    'time_in_raw' => $data['time_in'],
                    'time_out_raw' => $data['time_out'],
                    'time_in_parsed' => $timeIn->format('Y-m-d H:i'),
                    'time_out_parsed' => $timeOut->format('Y-m-d H:i'),
                    'duration' => $durationInHours,
                    'is_overnight' => $timeOut->format('H:i') <= $timeIn->format('H:i')
                ]);

                // Store the calculated times for break validation
                $this->shiftTimeIn = $timeIn;
                $this->shiftTimeOut = $timeOut;

                if ($durationInHours <= 0) {
                    throw new InvalidArgumentException('Invalid shift duration');
                }

                if ($durationInHours > 24) {
                    throw new InvalidArgumentException('Shift duration cannot exceed 24 hours');
                }
            } catch (\Exception $e) {
                \Log::error('Time validation error:', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw new InvalidArgumentException('Invalid time format provided');
            }
        }

        // Validate break times
        if (!empty($data['is_no_break']) && $data['is_no_break'] === false) {
            if (empty($data['break_in']) || empty($data['break_out'])) {
                throw new InvalidArgumentException('Break times are required when break is enabled');
            }

            $breakIn = strtotime($data['break_in']);
            $breakOut = strtotime($data['break_out']);
            $timeIn = strtotime($data['time_in']);
            $timeOut = strtotime($data['time_out']);

            if ($breakIn < $timeIn || $breakOut > $timeOut) {
                throw new InvalidArgumentException('Break times must be within shift hours');
            }

            if ($breakOut <= $breakIn) {
                throw new InvalidArgumentException('Break out must be after break in');
            }
        }
    }

    /**
     * Update an existing shift
     *
     * @param int $id
     * @param array $data
     * @return Shift|null
     * @throws InvalidArgumentException
     */
    public function updateShift(int $id, array $data): ?Shift
    {
        $this->validateBusinessRules($data);
    
        // Get the current shift data before update
        $oldShift = $this->shiftRepository->findShiftById($id);
        $oldValues = $oldShift->toArray();
        
        // Update the shift
        $updatedShift = $this->shiftRepository->updateShift($id, $data);
        
        // Log the update in audit trail
        $this->auditTrailService->log(
            'updated',
            'Shift',
            'Updated shift with ID: ' . $id,
            $oldValues,
            $updatedShift->toArray()
        );

        return $updatedShift;
    }

    /**
     * Delete a shift
     *
     * @param int $id
     * @return bool
     */
    public function deleteShift(int $id): bool
    {
        // Get the current shift data before deletion
        $shift = $this->shiftRepository->findShiftById($id);
        $oldValues = $shift->toArray();
        
        // Delete the shift
        $result = $this->shiftRepository->deleteShift($id);
        
        if ($result) {
            // Log the deletion in audit trail
            $this->auditTrailService->log(
                'deleted',
                'Shift',
                'Deleted shift with ID: ' . $id,
                $oldValues,
                null // No new values for deletion
            );
        }

        return $result;
    }
}