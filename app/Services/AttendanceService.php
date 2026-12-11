<?php

namespace App\Services;

use App\Models\StaffAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;

class AttendanceService
{
    /**
     * Record automatic login attendance for a user if they have a Staff profile
     * and do not already have an attendance record for that date.
     *
     * @return array{status: string, attendance: ?StaffAttendance}
     */
    public function recordLoginAttendance(User $user, array $payload = [], bool $isOfflineSync = false): array
    {
        $staff = $user->resolveStaffProfile();
        if (!$staff) {
            return ['status' => 'no_staff_profile', 'attendance' => null];
        }

        $capturedAt = !empty($payload['captured_at'])
            ? Carbon::parse($payload['captured_at'])->timezone(config('app.timezone'))
            : now();

        $attendanceDate = $capturedAt->toDateString();

        $existing = StaffAttendance::withoutGlobalScopes()
            ->where('staff_id', $staff->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->first();

        if ($existing) {
            return ['status' => 'duplicate_skipped', 'attendance' => $existing];
        }

        $latitude = isset($payload['latitude']) && $payload['latitude'] !== '' ? (float) $payload['latitude'] : null;
        $longitude = isset($payload['longitude']) && $payload['longitude'] !== '' ? (float) $payload['longitude'] : null;
        $hasCoordinates = $latitude !== null && $longitude !== null;

        $locationMissing = filter_var($payload['location_missing'] ?? !$hasCoordinates, FILTER_VALIDATE_BOOLEAN) || !$hasCoordinates;
        $locationStatus = $payload['location_status'] ?? ($hasCoordinates ? 'captured' : 'unavailable');
        $locationAddress = $payload['location_address'] ?? null;

        if ($hasCoordinates && empty($locationAddress)) {
            $locationAddress = $this->resolveReadableAddress($latitude, $longitude);
        }

        $notes = $locationMissing
            ? 'Auto-marked on login (Location missing: ' . $locationStatus . ')'
            : 'Auto-marked on login';

        try {
            $attendance = new StaffAttendance([
                'staff_id' => $staff->id,
                'user_id' => $user->id,
                'attendance_date' => $attendanceDate,
                'check_in_time' => $capturedAt,
                'status' => 'present',
                'notes' => $notes,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'location_address' => $locationAddress,
                'location_missing' => $locationMissing,
                'location_status' => $locationStatus,
                'login_source' => $isOfflineSync ? 'offline_sync' : 'online',
                'synced_at' => $isOfflineSync ? now() : null,
            ]);
            $attendance->branch_id = $staff->branch_id ?? $user->branch_id ?? 1;
            $attendance->save();

            return ['status' => 'recorded', 'attendance' => $attendance];
        } catch (QueryException $e) {
            // Handle concurrent duplicate insert on unique(staff_id, attendance_date)
            $existing = StaffAttendance::withoutGlobalScopes()
                ->where('staff_id', $staff->id)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();

            return ['status' => 'duplicate_skipped', 'attendance' => $existing];
        }
    }

    /**
     * Best-effort reverse geocoding for a readable address when online.
     */
    protected function resolveReadableAddress(float $latitude, float $longitude): ?string
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        try {
            $response = Http::timeout(2)
                ->withHeaders([
                    'User-Agent' => 'CrimpersSalonPOS/1.0',
                    'Accept-Language' => 'en',
                ])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                ]);

            if ($response->successful()) {
                $displayName = $response->json('display_name');
                if (is_string($displayName) && trim($displayName) !== '') {
                    return mb_substr(trim($displayName), 0, 500);
                }
            }
        } catch (\Throwable $e) {
            // Network unavailable or timeout; keep coordinates without blocking login
        }

        return null;
    }
}

