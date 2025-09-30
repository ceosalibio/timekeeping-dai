<?php
namespace App\Repositories;
use App\Models\Overtime;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OvertimeRepository
{
   
    /**
     * Get all overtime entries with optional filters
     *
     * @param array $filters Associative array of filters
     * @return LengthAwarePaginator Paginated list of overtime entries
     */
    public function getAllFilteredOvertime(array $filters = [], int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Overtime::query();

        // Apply filters
        if (isset($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if (isset($filters['overtime_date'])) {
            $query->whereDate('overtime_date', $filters['overtime_date']);
        }
        if (isset($filters['time_in'])) {
            $query->whereTime('time_in', '>=', $filters['time_in']);
        }
        if (isset($filters['time_out'])) {
            $query->whereTime('time_out', '<=', $filters['time_out']);
        }
        if (isset($filters['total_hours'])) {
            $query->where('total_hours', '>=', $filters['total_hours']);
        }
        if (isset($filters['approval_status'])) {
            $query->where('approval_status', 'like', '%' . $filters['approval_status'] . '%');
        }
        if (isset($filters['reason'])) {
            $query->where('reason', 'like', '%' . $filters['reason'] . '%');
        }
        if (isset($filters['approved_by'])) {
            $query->where('approved_by', $filters['approved_by']);
        }
        if (isset($filters['is_approved'])) {
            if ($filters['is_approved'] === true) {
                $query->where('approval_status', 'approved');
            } elseif ($filters['is_approved'] === false) {
                $query->where(function (Builder $q) {
                    $q->where('approval_status', '!=', 'approved')
                      ->orWhereNull('approval_status');
                });
            }
        }
        // if (isset($filters['is_rejected'])) {
        //     if ($filters['is_rejected'] === true) {
        //         $query->where('approval_status', '!=', 'approved');
        //     } elseif ($filters['is_rejected'] === false) {
        //         $query->where(function (Builder $q) {
        //             $q->where('approval_status', '!=', 'rejected')
        //               ->orWhereNull('approval_status');
        //         });
        //     }
        // }

        return $query->orderBy('overtime_date', 'desc')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Find an overtime entry by its ID
     *
     * @param int $id
     * @return Overtime|null
     */
    public function findOvertimeById(int $id): ?Overtime
    {
        return Overtime::find($id);
    }

    /**
     * Create a new overtime entry
     *
     * @param array $data
     * @return Overtime
     */
    public function createOvertime(array $data): Overtime
    {
        try {
            // Debug logging
            \Log::info('Creating/Updating overtime:', [
                'employee_id' => $data['employee_id'] ?? null,
                'overtime_date' => $data['overtime_date'] ?? null,
                'data' => $data
            ]);

            return Overtime::updateOrCreate(
                [
                    'employee_id' => $data['employee_id'],
                    'overtime_date' => $data['overtime_date']
                ],
                [
                    'time_in' => $data['time_in'],
                    'time_out' => $data['time_out'],
                    'total_hours' => $data['total_hours'] ?? 0,
                    'reason' => $data['reason'] ?? null,
                    'approval_status' => $data['approval_status'] ?? 'pending',
                    'approved_by' => $data['approved_by'] ?? null,
                    'updated_at' => now()
                ]
            );
        } catch (\Exception $e) {
            \Log::error('Error creating/updating overtime:', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing overtime entry
     *
     * @param int $id
     * @param array $data
     * @return Overtime|null
     */
    public function updateOvertime(int $id, array $data): ?Overtime
    {
        $overtime = Overtime::find($id);
        if ($overtime) {
            $overtime->update($data);
            return $overtime;
        }
        return null;
    }

    /**
     * Delete an overtime entry by its ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteOvertime(int $id): bool
    {
        $overtime = Overtime::find($id);
        if ($overtime) {
            $overtime->delete();
            return true;
        }
        return false;
    }
}
