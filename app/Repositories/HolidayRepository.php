<?php
namespace App\Repositories;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HolidayRepository
{
    /**
     * Get filtered and paginated holidays.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredHolidays(array $filters, int $perPage = 10, int $page = 1): LengthAwarePaginator
    {
        $query = Holiday::query();

        // Date filters
        if (!empty($filters['start_date'])) {
            $query->where('holiday_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('holiday_date', '<=', $filters['end_date']);
        }

        // Description filter
        if (!empty($filters['description'])) {
            $query->where('name', 'like', "%{$filters['description']}%");
        }

        // Type filter
        if (!empty($filters['type'])) {
            $query->where('type', 'like', "%{$filters['type']}%");
        }

        // Status filter
        // if (isset($filters['is_active'])) {
        //     $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        // }

        return $query->orderBy('holiday_date', 'asc')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Find a holiday by its ID.
     *
     * @param int $id
     * @return Holiday|null
     */
    public function findHolidayById(int $id): ?Holiday
    {
        return Holiday::find($id);
    }

    /**
     * Create a new holiday.
     *
     * @param array $data
     * @return Holiday
     */
    public function createHoliday(array $data): Holiday
    {
    // Debug logging
    \Log::info('Creating/Updating holiday:', [
        'data' => $data,
        'holiday_date' => $data['holiday_date'] ?? null
    ]);

    return Holiday::updateOrCreate(
        [
            'holiday_date' => $data['holiday_date']
        ],
        [
            'name' => $data['name'],
            'type' => $data['type'],
            // 'is_active' => $data['is_active'] ?? true,
            'updated_at' => now()
        ]
    );
}

    /**
     * Update an existing holiday.
     *
     * @param int $id
     * @param array $data
     * @return Holiday|null
     */
    public function updateHoliday(int $id, array $data): ?Holiday
    {
        $holiday = Holiday::find($id);
        if ($holiday) {
            $holiday->update($data);
            return $holiday;
        }
        return null;
    }

    /**
     * Delete a holiday by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteHoliday(int $id): bool
    {
        $holiday = Holiday::find($id);
        if ($holiday) {
            $holiday->delete();
            return true;
        }
        return false;
    }

}