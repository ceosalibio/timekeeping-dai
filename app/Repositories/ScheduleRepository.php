<?php

namespace App\Repositories;

use App\Models\Schedule;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleRepository
{
    /**
     * Get filtered and paginated schedules.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredSchedules(array $filters, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Schedule::query()->with(['shift', 'employee']);

        // Date filters
        if (!empty($filters['start_date'])) {
            $query->where('schedule_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('schedule_date', '<=', $filters['end_date']);
        }
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['month'])) {
            $query->whereMonth('schedule_date', $filters['month']);
        }

       

        // Shift filter
        if (!empty($filters['shift_id'])) {
            echo "Filtering by shift ID: " . $filters['shift_id'];
            $query->where('shift_id', $filters['shift_id']);
        }

        // Status filter
        // if (isset($filters['is_active'])) {
        //     $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        // }

        // Days of week filter
        // if (!empty($filters['days_of_week'])) {
        //     $query->where(function ($query) use ($filters) {
        //         foreach ($filters['days_of_week'] as $day) {
        //             $query->whereJsonContains('days_of_week', $day);
        //         }
        //     });
        // }

        // Description search
        if (!empty($filters['description'])) {
            $query->where('description', 'like', "%{$filters['description']}%");
        }

        // Add sorting
        $query->orderBy('schedule_date', 'desc');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Find schedule by ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findScheduleById(int $id): ?Schedule
    {
        return Schedule::with('shift')->find($id);
    }

    /**
     * Bulk create or update schedules
     *
     * @param array $scheduleData
     * @return array
     */
    public function createSchedule(array $scheduleData): array
    {
        $chunkSize = 1000;
        $processed = [];

        DB::beginTransaction();
        try {
            // Process in chunks to avoid memory issues
            foreach (array_chunk($scheduleData, $chunkSize) as $chunk) {
                $dates = array_column($chunk, 'schedule_date');
                $employeeIds = array_column($chunk, 'employee_id');

                // Get existing schedules
                $existing = Schedule::whereIn('employee_id', $employeeIds)
                    ->whereIn('schedule_date', $dates)
                    ->get()
                    ->keyBy(function ($item) {
                        return $item->employee_id . '_' . $item->schedule_date;
                    });

                $toInsert = [];
                $toUpdate = [];

                foreach ($chunk as $schedule) {
                    $key = $schedule['employee_id'] . '_' . $schedule['schedule_date'];

                    if (isset($existing[$key])) {
                        $toUpdate[] = [
                            'id' => $existing[$key]->id,
                            'shift_id' => $schedule['shift_id'],
                            'updated_at' => now()
                        ];
                    } else {
                        $toInsert[] = $schedule;
                    }
                }

                // Bulk insert new records
                if (!empty($toInsert)) {
                    Schedule::insert($toInsert);
                }

                // Bulk update existing records
                if (!empty($toUpdate)) {
                    foreach ($toUpdate as $update) {
                        Schedule::where('id', $update['id'])
                            ->update([
                                'shift_id' => $update['shift_id'],
                                'updated_at' => $update['updated_at']
                            ]);
                    }
                }

                $processed = array_merge($processed, $toInsert);
            }

            DB::commit();
            return $processed;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update existing schedule
     *
     * @param int $id
     * @param array $data
     * @return Schedule|null
     */
    public function updateSchedule(int $id, array $data): ?Schedule
    {
        $schedule = $this->findScheduleById($id);
        if ($schedule) {
            $schedule->update($data);
            return $schedule->fresh();
        }
        return null;
    }

    /**
     * Delete schedule
     *
     * @param int $id
     * @return bool
     */
    public function deleteSchedule(int $id): bool
    {
        $schedule = $this->findScheduleById($id);
        if ($schedule) {
            return $schedule->delete();
        }
        return false;
    }

    /**
     * Get schedules for an employee within a date range
     *
     * @param string $employeeId
     * @param string $startDate
     * @param string $endDate
     * @return Collection
     */
    public function getSchedulesByEmployeeAndDateTimeIn(string $employeeId, string $startDate)
    {   
        $timestamp = strtotime($startDate);
        $startDate = date('Y-m-d', $timestamp);
        return Schedule::with('shift')
            ->where('employee_id', $employeeId)
            ->where('schedule_date', $startDate)
            ->first();
    }
}