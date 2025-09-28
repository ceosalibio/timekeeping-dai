<?php
namespace App\Services;
use App\Repositories\HolidayRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use App\Services\AuditTrailService;
use App\Models\Holiday;

class HolidayService
{
    protected HolidayRepository $holidayRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(HolidayRepository $holidayRepository, AuditTrailService $auditTrailService)
    {
        $this->holidayRepository = $holidayRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all holidays with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllHolidays(array $params = []): LengthAwarePaginator
    {
        $validator = Validator::make($params, [
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'description' => 'nullable|string',
            'type' => 'nullable|string|in:regular,special',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->holidayRepository->getFilteredHolidays($filters, $limit, $page);
    }

    /**
     * Process and sanitize filter parameters
     *
     * @param array $params
     * @return array
     */
    protected function processFilters(array $params): array
    {
        return [
            'start_date' => $params['start_date'] ?? null,
            'end_date' => $params['end_date'] ?? null,
            'description' => $params['description'] ?? null,
            'type' => $params['type'] ?? null,
        ];
    }

    /**
     * Find a holiday by its ID
     *
     * @param int $id
     * @return Holiday|null
     */
    public function findHolidayById(int $id): ?Holiday
    {
        return $this->holidayRepository->findHolidayById($id);
    }

    /**
     * Create a new holiday
     *
     * @param array $data
     * @return Holiday
     * @throws InvalidArgumentException
     */
    public function createHoliday(array $data): Holiday
    {
        // Debug logging
        \Log::info('Creating holiday with data:', $data);

        $validator = Validator::make($data, [
            'holiday_date' => 'required|date_format:Y-m-d',
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $newHoliday = $this->holidayRepository->createHoliday($data);
        $this->auditTrailService->log(
            'created',
            'holiday',
            'Created new holiday',
            null,
            $newHoliday->toArray()
        );

        return $newHoliday;
    }

    /**
     * Update an existing holiday
     *
     * @param int $id
     * @param array $data
     * @return Holiday|null
     * @throws InvalidArgumentException
     */
    public function updateHoliday(int $id, array $data): ?Holiday
    {
        $validator = Validator::make($data, [
            'holiday_date' => 'nullable|date_format:Y-m-d|unique:holidays,holiday_date,' . $id,
            'name' => 'nullable|string|max:255',
            'type' => 'nullable|string|in:regular,special',
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $oldHoliday = $this->holidayRepository->findHolidayById($id);
        if (!$oldHoliday) {
            throw new InvalidArgumentException('Holiday not found');
        }
        $result = $this->holidayRepository->updateHoliday($id, $data);
        $this->auditTrailService->log(
            'updated',
            'holiday',
            'Updated holiday with ID: ' . $id,
            $oldHoliday->toArray(),
            $result ? $result->toArray() : null
        );

        return $result;
    }
    /**
     * Delete a holiday by its ID
     *
     * @param int $id
     * @return bool
     */ 

    public function deleteHoliday(int $id): bool
    {
        // Get the current holiday data before deletion
        $holiday = $this->holidayRepository->findHolidayById($id);
        $oldValues = $holiday->toArray();
        
        // Delete the holiday
        $result = $this->holidayRepository->deleteHoliday($id);
        
        if ($result) {
            // Log the deletion in audit trail
            $this->auditTrailService->log(
                'deleted',
                'holiday',
                'Deleted holiday with ID: ' . $id,
                $oldValues,
                null
            );
        }

        return $result;
    }
}