<?php
namespace App\Repositories;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ShiftRepository
{
    /**
     * Get filtered and paginated shifts.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredShifts(array $filters, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Shift::query();

        // Time filters
        if (!empty($filters['time_in'])) {
            $query->where('time_in', 'like', "%{$filters['time_in']}%");
        }

        if (!empty($filters['time_out'])) {
            $query->where('time_out', 'like', "%{$filters['time_out']}%");
        }

        if (!empty($filters['max_time_in'])) {
            $query->where('max_time_in', 'like', "%{$filters['max_time_in']}%");
        }

        // Break and type filters
        if (isset($filters['is_no_break'])) {
            $query->where('is_no_break', filter_var($filters['is_no_break'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($filters['is_remote'])) {
            $query->where('is_remote', filter_var($filters['is_remote'], FILTER_VALIDATE_BOOLEAN));
        }

        if (isset($filters['is_traverse'])) {
            $query->where('is_traverse', filter_var($filters['is_traverse'], FILTER_VALIDATE_BOOLEAN));
        }

        // Break time filters
        if (!empty($filters['break_in'])) {
            $query->where('break_in', 'like', "%{$filters['break_in']}%");
        }

        if (!empty($filters['break_out'])) {
            $query->where('break_out', 'like', "%{$filters['break_out']}%");
        }

        // Other filters
        if (!empty($filters['description'])) {
            $query->where('description', 'like', "%{$filters['description']}%");
        }

        if (!empty($filters['min_work_hours'])) {
            $query->where('min_work_hours', $filters['min_work_hours']);
        }

        if (!empty($filters['color'])) {
            $query->where('color', $filters['color']);
        }

        // Add sorting if needed
        $query->orderBy('created_at', 'desc');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Find a shift by its ID.
     *
     * @param int $id
     * @return Shift|null
     */
    public function findShiftById(int $id): ?Shift
    {
        return Shift::find($id);
    }

    /**
     * Create a new shift.
     *
     * @param array $data
     * @return Shift
     */
    public function createShift(array $data): Shift
    {
        return Shift::create($data);
    }

    /**
     * Update an existing shift.
     *
     * @param int $id
     * @param array $data
     * @return Shift|null
     */
    public function updateShift(int $id, array $data): ?Shift
    {
        $shift = Shift::find($id);
        if ($shift) {
            $shift->update($data);
        }
        return $shift;
    }

    /**
     * Delete a shift by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteShift(int $id): bool
    {
        $shift = Shift::find($id);
        if ($shift) {
            return (bool) $shift->delete();
        }
        return false;
    }
}