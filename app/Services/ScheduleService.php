<?php
namespace App\Services;
use App\Repositories\ScheduleRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Schedule;
use Carbon\Carbon;

class ScheduleService
{
    protected ScheduleRepository $scheduleRepository;

    public function __construct(ScheduleRepository $scheduleRepository)
    {
        $this->scheduleRepository = $scheduleRepository;
    }

    /**
     * Get all schedules with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllSchedules(array $params = []): LengthAwarePaginator
    {

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'month' => 'nullable|date_format:Y-m',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'description' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 10;

        return $this->scheduleRepository->getFilteredSchedules($filters, $limit, $page);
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

        if (isset($params['start_date'])) {
            $filters['start_date'] = $params['start_date'];
        }

        if (isset($params['end_date'])) {
            $filters['end_date'] = $params['end_date'];
        }

        if (isset($params['shift_id'])) {
            $filters['shift_id'] = (int)$params['shift_id'];
        }

       if(isset($params['employee_id'])) {
            $filters['employee_id'] = $params['employee_id'];
        }

        if (isset($params['month'])) {
            $filters['month'] = Carbon::parse($params['month'])->month;
        }
        return $filters;
    }

    /**
     * Find schedule by ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findScheduleById(int $id): ?Schedule
    {
        return $this->scheduleRepository->find($id);
    }

     /**
     * Create bulk schedules for multiple employees
     *
     * @param array $data
     * @return array
     * @throws InvalidArgumentException
     */
    public function createSchedule(array $data): array
    {
        $validator = Validator::make($data, [
            'employee_ids' => 'required|array',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'monday_shift_id' => 'required|exists:shifts,id',
            'tuesday_shift_id' => 'required|exists:shifts,id',
            'wednesday_shift_id' => 'required|exists:shifts,id',
            'thursday_shift_id' => 'required|exists:shifts,id',
            'friday_shift_id' => 'required|exists:shifts,id',
            'saturday_shift_id' => 'required|exists:shifts,id',
            'sunday_shift_id' => 'required|exists:shifts,id',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        
        // Map days to shift_ids
        $dayShiftMap = [
            1 => $data['monday_shift_id'],
            2 => $data['tuesday_shift_id'],
            3 => $data['wednesday_shift_id'],
            4 => $data['thursday_shift_id'],
            5 => $data['friday_shift_id'],
            6 => $data['saturday_shift_id'],
            7 => $data['sunday_shift_id'],
        ];

        $scheduleData = [];

        // Prepare all schedule data
        foreach ($data['employee_ids'] as $employeeId) {
            $currentDate = clone $startDate;
            while ($currentDate <= $endDate) {
                $dayOfWeek = $currentDate->dayOfWeek ?: 7;
                $scheduleData[] = [
                    'employee_id' => $employeeId,
                    'shift_id' => $dayShiftMap[$dayOfWeek],
                    'schedule_date' => $currentDate->format('Y-m-d'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $currentDate->addDay();
            }
        }

        // Let repository handle the bulk operations
        return $this->scheduleRepository->createSchedule($scheduleData);
    }


    public function updateSchedule(int $id, array $data): ?Schedule
    {
        $validator = Validator::make($data, [
            'employee_id' => 'sometimes|required|string',
            'shift_id' => 'sometimes|required|integer|exists:shifts,id',
            'schedule_date' => 'sometimes|required|date',
            'description' => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        return $this->scheduleRepository->updateSchedule($id, $data);
    }

    /**
     * Delete schedule by ID
     *
     * @param int $id
     * @return bool
     */ 
    public function deleteSchedule(int $id): bool
    {
        return $this->scheduleRepository->deleteSchedule($id);
    }

}
