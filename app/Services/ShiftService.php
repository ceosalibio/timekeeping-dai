<?php
namespace App\Services;

use App\Repositories\ShiftRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Shift;

class ShiftService
{
    protected ShiftRepository $shiftRepository;

    public function __construct(ShiftRepository $shiftRepository)
    {
        $this->shiftRepository = $shiftRepository;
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
        $validator = Validator::make($params, [
            'time_in' => 'nullable|date_format:H:i',
            'time_out' => 'nullable|date_format:H:i',
            'is_no_break' => 'nullable|boolean',
            'is_remote' => 'nullable|boolean',
            'is_traverse' => 'nullable|boolean',
            'max_time_in' => 'nullable|date_format:H:i',
            'break_in' => 'nullable|date_format:H:i',
            'break_out' => 'nullable|date_format:H:i',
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

        return $this->shiftRepository->createShift($data);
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
            $timeIn = strtotime($data['time_in']);
            $timeOut = strtotime($data['time_out']);
            
            if ($timeOut <= $timeIn) {
                throw new InvalidArgumentException('Time out must be after time in');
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
        return $this->shiftRepository->updateShift($id, $data);
    }

    /**
     * Delete a shift
     *
     * @param int $id
     * @return bool
     */
    public function deleteShift(int $id): bool
    {
        return $this->shiftRepository->deleteShift($id);
    }
}