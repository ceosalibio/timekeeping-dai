<?php
namespace App\Repositories;
use App\Models\TimeEntries;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TimeEntriesRepository
{

    /**
     * Get filtered and paginated time entries.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredTimeEntries(array $filters, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = TimeEntries::query()->with(['schedule.shift', 'employee']);

        // Date range filters
        if (!empty($filters['start_date'])) {
            $query->whereDate('time_in', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->whereDate('time_in', '<=', $filters['end_date']);
        }

        // Employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        // Schedule and Shift filters
        if (!empty($filters['schedule_id'])) {
            $query->where('schedule_id', $filters['schedule_id']);
        }

        if (!empty($filters['shift_id'])) {
            $query->whereHas('schedule', function ($q) use ($filters) {
                $q->where('shift_id', $filters['shift_id']);
            });
        }

        // Remote and Traverse filters through shift relationship
        if (isset($filters['is_remote'])) {
            $isRemote = filter_var($filters['is_remote'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('schedule.shift', function ($q) use ($isRemote) {
                $q->where('is_remote', $isRemote);
            });
        }

        if (isset($filters['is_traverse'])) {
            $isTraverse = filter_var($filters['is_traverse'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('schedule.shift', function ($q) use ($isTraverse) {
                $q->where('is_traverse', $isTraverse);
            });
        }

        // Break time filters
        if (!empty($filters['break_in'])) {
            $query->whereNotNull('break_in')
                ->whereTime('break_in', '=', $filters['break_in']);
        }

        if (!empty($filters['break_out'])) {
            $query->whereNotNull('break_out')
                ->whereTime('break_out', '=', $filters['break_out']);
        }

        // Status and condition filters
        if (isset($filters['on_leave'])) {
            $query->where('on_leave', filter_var($filters['on_leave'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($filters['with_dtr_correction'])) {
            $query->where('with_dtr_correction', filter_var($filters['with_dtr_correction'], FILTER_VALIDATE_BOOLEAN));
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Debug logging
        \Log::info('Time entries query:', [
            'filters' => $filters,
            'sql' => $query->toSql(),
            'bindings' => $query->getBindings()
        ]);

        return $query->orderBy('time_in', 'desc')
                    ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Find a time entry by its ID.
     *
     * @param int $id
     * @return TimeEntries|null
     */
    public function findTimeEntryById(int $id): ?TimeEntries
    {
        return TimeEntries::with(['schedule.shift', 'employee'])->find($id);
    }   
    /**
     * Create a new time entry.
     *
     * @param array $data
     * @return TimeEntries
     */
    public function createTimeEntry(array $data): TimeEntries
    {
        // Debug logging
        \Log::info('Creating/Updating time entry:', [
            'data' => $data,
            'employee_id' => $data['employee_id'] ?? null,
            'schedule_id' => $data['schedule_id'] ?? null
        ]);

        return TimeEntries::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'schedule_id' => $data['schedule_id']
            ],
            [
                'time_in' => $data['time_in'],
                'time_out' => $data['time_out'] ?? null,
                'break_in' => $data['break_in'] ?? null,
                'break_out' => $data['break_out'] ?? null,
                'on_leave' => $data['on_leave'] ?? false,
                'leave_type' => $data['leave_type'] ?? null,
                'with_dtr_correction' => $data['with_dtr_correction'] ?? false,
                'source' => $data['source'] ?? 'system',
                'status' => $data['status'] ?? 'pending',
                'updated_at' => now()
            ]
        );
    }
    /**
     * Update an existing time entry.
     *
     * @param int $id
     * @param array $data
     * @return TimeEntries|null
     */
    public function updateTimeEntry(int $id, array $data): ?TimeEntries
    {
        $timeEntry = $this->findTimeEntryById($id);
        if ($timeEntry) {
            $timeEntry->update($data);
            return $timeEntry;
        }
        return null;
    }
    /**
     * Delete a time entry.
     *
     * @param int $id
     * @return bool
     */
    public function deleteTimeEntry(int $id): bool
    {
        $timeEntry = $this->findTimeEntryById($id);
        if ($timeEntry) {
            return $timeEntry->delete();
        }
        return false;
    }

    
}