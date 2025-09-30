<?php
namespace App\Services;
use App\Repositories\OvertimeRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Overtime;
use Carbon\Carbon;
use App\Services\AuditTrailService;

class OvertimeService
{
    protected OvertimeRepository $overtimeRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(OvertimeRepository $overtimeRepository, AuditTrailService $auditTrailService)
    {
        $this->overtimeRepository = $overtimeRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all overtime entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllOvertime(array $params = []): LengthAwarePaginator
    {

        // Convert string boolean values to actual booleans
        // if (isset($params['is_approved'])) {
        //     $params['is_approved'] = filter_var($params['is_approved'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        // }
        // if (isset($params['is_rejected'])) {
        //     $params['is_rejected'] = filter_var($params['is_rejected'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        // }
        $validator = Validator::make($params, [
            'employee_id' => 'nullable|string',
            'overtime_date' => 'nullable|date_format:Y-m-d',
            'time_in' => 'nullable|date_format:H:i:s',
            'time_out' => 'nullable|date_format:H:i:s',
            'total_hours' => 'nullable|numeric|min:0',
            'approval_status' => 'nullable|string',
            'reason' => 'nullable|string',
            'approved_by' => 'nullable|string',
            // 'is_approved' => 'nullable|boolean',
            // 'is_rejected' => 'nullable|boolean',
            // 'approved_by' => 'nullable|string|exists:users,id',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->overtimeRepository->getAllFilteredOvertime($filters, $limit, $page);
    }

    protected function processFilters(array $params): array
    {
        return [
            'employee_id' => $params['employee_id'] ?? null,
            'overtime_date' => $params['overtime_date'] ?? null,
            'time_in' => $params['time_in'] ?? null,
            'time_out' => $params['time_out'] ?? null,
            'total_hours' => $params['total_hours'] ?? null,
            'approval_status' => $params['approval_status'] ?? null,
            'reason' => $params['reason'] ?? null,
            'approved_by' => $params['approved_by'] ?? null,
            // 'is_approved' => $params['is_approved'] ?? null,
            // 'is_rejected' => $params['is_rejected'] ?? null,
        ];
    }
    /**
     * Find an overtime entry by its ID
     *
     * @param int $id
     * @return Overtime|null
     */
    public function findOvertimeById(int $id): ?Overtime
    {
        return $this->overtimeRepository->findOvertimeById($id);
    }

    /**
     * Create a new overtime entry
     *
     * @param array $data
     * @return Overtime
     * @throws InvalidArgumentException
     */ 
    public function createOvertime(array $data): Overtime
    {
        // Validate input data
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'overtime_date' => 'required|date_format:Y-m-d',
            'time_in' => 'required|date_format:H:i:s',
            'time_out' => 'required|date_format:H:i:s|after:time_in',
            'total_hours' => 'required|numeric|min:0',
            'reason' => 'nullable|string',
            'approval_status' => 'nullable|string',
            'approved_by' => 'nullable|string|exists:users,id',
            // 'is_approved' => 'nullable|boolean',
            // 'is_rejected' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Create the overtime entry
        $overtime = $this->overtimeRepository->createOvertime($data);

        // Log the creation in audit trails
         $this->auditTrailService->log(
            'created',
            'overtime',
            'Created new overtime ',
            null,
            $overtime->toArray()
        );

        return $overtime;
    }

    /**
     * Update an existing overtime entry
     *
     * @param int $id
     * @param array $data
     * @return Overtime|null
     * @throws InvalidArgumentException
     */
    public function updateOvertime(int $id, array $data): ?Overtime
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Validate input data
        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'overtime_date' => 'nullable|date_format:Y-m-d',
            'time_in' => 'nullable|date_format:H:i:s',
            'time_out' => 'nullable|date_format:H:i:s|after:time_in',
            'total_hours' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
            'approval_status' => 'nullable|string',
            'approved_by' => 'nullable|string|exists:users,id',
            // 'is_approved' => 'nullable|boolean',
            // 'is_rejected' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingOvertime->toArray();

        // Update the overtime entry
        $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $data);

        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'overtime',
            'Updated overtime entry with ID: ' . $id,
            $oldValues,
            $updatedOvertime ? $updatedOvertime->toArray() : null
        );

        return $updatedOvertime;
    }

    /**
     * Delete an overtime entry by its ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteOvertime(int $id): bool
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Log the deletion in audit trails
        $this->auditTrailService->log(
            'deleted',
            'overtime',
            'Deleted overtime entry with ID: ' . $id,
            $existingOvertime->toArray(),
            null
        );

        return $this->overtimeRepository->deleteOvertime($id);
    }

}


   