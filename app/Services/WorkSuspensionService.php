<?php
namespace App\Services;
use App\Repositories\WorkSuspensionRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\WorkSuspension;
use Carbon\Carbon;
use App\Services\AuditTrailService;

class WorkSuspensionService
{
    protected WorkSuspensionRepository $workSuspensionRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(WorkSuspensionRepository $workSuspensionRepository, AuditTrailService $auditTrailService)
    {
        $this->workSuspensionRepository = $workSuspensionRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all schedules with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllWorkSuspensions(array $params = []): LengthAwarePaginator
    {

        // Convert string boolean values to actual booleans
        if (isset($params['is_whole_day'])) {
            $params['is_whole_day'] = filter_var($params['is_whole_day'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_final'])) {
            $params['is_final'] = filter_var($params['is_final'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'name' => 'nullable|string',
            'description' => 'nullable|string',
            'is_whole_day' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->workSuspensionRepository->getFilteredWorkSuspensions($filters, $limit, $page);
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
            'employee_id' => $params['employee_id'] ?? null,
            'start_date' => $params['start_date'] ?? null,
            'end_date' => $params['end_date'] ?? null,
            'name' => $params['name'] ?? null,
            'description' => $params['description'] ?? null,
            'is_whole_day' => isset($params['is_whole_day']) ? (bool)$params['is_whole_day'] : null,
            'is_final' => isset($params['is_final']) ? (bool)$params['is_final'] : null,
        ];
    }

    /**
     * Find a holiday by its ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findWorkSuspensionById(int $id): ?WorkSuspension
    {
        return $this->workSuspensionRepository->findWorkSuspensionById($id);
    }

    /**
     * Create a new holiday
     *
     * @param array $data
     * @return WorkSuspension
     * @throws InvalidArgumentException
     */
    public function createWorkSuspension(array $data): WorkSuspension
    {
        \Log::info('Creating work suspension with data:', $data);

        $validator = Validator::make($data, [
            'date_suspended' => 'required|date_format:Y-m-d',
            'time_suspended' => 'nullable|date_format:H:i',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_whole_day' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        \Log::info('Creating/Updating work suspension: ' . json_encode(['data' => $data, 'date_suspended' => $data['date_suspended']]));

        $result = $this->workSuspensionRepository->createWorkSuspension($data);
        $this->auditTrailService->log(
            'created',
            'work_suspension',
            'Created new work suspension',
            null,
            $result->toArray()
         );
        return $result;
    }
    /**
     * Update an existing work suspension
     *
     * @param int $id
     * @param array $data
     * @return WorkSuspension
     * @throws InvalidArgumentException
     */
    public function updateWorkSuspension(int $id, array $data): WorkSuspension
    {
        $validator = Validator::make($data, [
            'date_suspended' => 'nullable|date_format:Y-m-d',
            'time_suspended' => 'nullable|date_format:H:i',
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_whole_day' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldWorkSuspension = $this->workSuspensionRepository->findWorkSuspensionById($id);
        if (!$oldWorkSuspension) {
            throw new InvalidArgumentException('Work suspension not found');
        }

        $result = $this->workSuspensionRepository->updateWorkSuspension($id, $data);
        $this->auditTrailService->log(
           'updated',
            'work_suspension',
            'Updated work suspension with ID: ' . $id,
            $oldWorkSuspension->toArray(),
            $result ? $result->toArray() : null
        );
        return $result;
    }

    /**
     * Delete holiday by ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteWorkSuspension(int $id): bool
    {
        $oldWorkSuspension = $this->workSuspensionRepository->findWorkSuspensionById($id);
        if (!$oldWorkSuspension) {
            throw new InvalidArgumentException('Work suspension not found');
        }
        $result = $this->workSuspensionRepository->deleteWorkSuspension($id);
        if ($result) {
            $this->auditTrailService->log(
                'deleted',
                'work_suspension',
                'Deleted work suspension with ID: ' . $id,
                $oldWorkSuspension->toArray(),
                null
            );
        }
        return $result;
    }
}