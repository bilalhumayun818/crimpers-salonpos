<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLocationLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AttendanceService
{
    /**
     * Record automatic login attendance on first login of the day,
     * and update the employee's current location + login location history on every login.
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

        $latitude = isset($payload['latitude']) && is_numeric($payload['latitude']) ? (float) $payload['latitude'] : null;
        $longitude = isset($payload['longitude']) && is_numeric($payload['longitude']) ? (float) $payload['longitude'] : null;
        $hasCoordinates = $latitude !== null
            && $longitude !== null
            && $latitude >= -90
            && $latitude <= 90
            && $longitude >= -180
            && $longitude <= 180;

        if (!$hasCoordinates) {
            $latitude = null;
            $longitude = null;
        }

        // Only flag location missing when coordinates truly do not exist
        $locationMissing = !$hasCoordinates;
        $locationStatus = $hasCoordinates
            ? 'captured'
            : ($payload['location_status'] ?? 'unavailable');
        if (!$hasCoordinates && isset($payload['latitude'], $payload['longitude']) && $payload['latitude'] !== '' && $payload['longitude'] !== '') {
            $locationStatus = 'invalid_coordinates';
        }

        $locationAddress = !empty($payload['location_address']) ? trim((string) $payload['location_address']) : null;
        if ($hasCoordinates && empty($locationAddress)) {
            $locationAddress = $this->findCachedAddress($latitude, $longitude)
                ?? $this->resolveReadableAddress($latitude, $longitude);
        }

        $loginSource = $isOfflineSync ? 'offline_sync' : 'online';

        // Always record login location history & update current location on every login
        $this->recordLocationHistoryAndCurrentLocation(
            $staff,
            $user,
            $capturedAt,
            $latitude,
            $longitude,
            $locationAddress,
            $locationMissing,
            $locationStatus,
            $loginSource
        );

        $latestLocation = StaffLocationLog::where('staff_id', $staff->id)
            ->whereDate('logged_at', $attendanceDate)
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->first();
        if ($latestLocation) {
            $latitude = $latestLocation->latitude;
            $longitude = $latestLocation->longitude;
            $locationAddress = $latestLocation->location_address;
            $locationMissing = (bool) $latestLocation->location_missing;
            $locationStatus = $latestLocation->location_status ?: ($locationMissing ? 'unavailable' : 'captured');
            $loginSource = $latestLocation->login_source ?: $loginSource;
        }

        $branch = $staff->branch_id
            ? Branch::withoutGlobalScopes()->find($staff->branch_id)
            : null;
        $branchMatchStatus = 'unavailable';
        $branchDistance = null;

        if (
            !$locationMissing
            && $branch
            && $branch->latitude !== null
            && $branch->longitude !== null
        ) {
            $branchDistance = $this->distanceInMeters(
                $latitude,
                $longitude,
                (float) $branch->latitude,
                (float) $branch->longitude
            );
            $branchMatchStatus = $branchDistance <= max(0, (int) $branch->allowed_radius_m)
                ? 'at_branch'
                : 'outside_branch';
        }

        $notes = $locationMissing
            ? 'Auto-marked on login (Location missing: ' . $locationStatus . ')'
            : 'Auto-marked on login';

        $locationAttributes = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_address' => $locationAddress,
            'location_missing' => $locationMissing,
            'location_status' => $locationStatus,
            'login_source' => $loginSource,
            'synced_at' => $loginSource === 'offline_sync' ? now() : null,
            'branch_match_status' => $branchMatchStatus,
            'branch_distance_m' => $branchDistance === null ? null : round($branchDistance, 1),
        ];
        $branchId = $staff->branch_id ?? $user->branch_id ?? 1;
        $existing = StaffAttendance::withoutGlobalScopes()
            ->where('staff_id', $staff->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->first();

        if ($existing) {
            $attendance = $this->refreshExistingAttendanceFromLogin(
                $existing,
                $user,
                $capturedAt,
                $locationAttributes,
                $branchId,
                $notes
            );

            return ['status' => 'duplicate_skipped', 'attendance' => $attendance];
        }

        try {
            $attendance = new StaffAttendance(array_merge([
                'staff_id' => $staff->id,
                'user_id' => $user->id,
                'attendance_date' => $attendanceDate,
                'check_in_time' => $capturedAt,
                'status' => 'present',
                'notes' => $notes,
            ], $locationAttributes));
            $attendance->branch_id = $branchId;
            $attendance->save();

            return ['status' => 'recorded', 'attendance' => $attendance];
        } catch (QueryException $e) {
            $existing = StaffAttendance::withoutGlobalScopes()
                ->where('staff_id', $staff->id)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();

            if (!$existing) {
                throw $e;
            }

            $attendance = $this->refreshExistingAttendanceFromLogin(
                $existing,
                $user,
                $capturedAt,
                $locationAttributes,
                $branchId,
                $notes
            );

            return ['status' => 'duplicate_skipped', 'attendance' => $attendance];
        }
    }

    protected function refreshExistingAttendanceFromLogin(
        StaffAttendance $attendance,
        User $user,
        Carbon $capturedAt,
        array $locationAttributes,
        int $branchId,
        string $notes
    ): StaffAttendance {
        $attendance->forceFill(array_merge($locationAttributes, [
            'user_id' => $user->id,
            'check_in_time' => $attendance->check_in_time ?? $capturedAt,
            'status' => 'present',
            'notes' => $attendance->notes ?: $notes,
        ]));

        if (!$attendance->branch_id) {
            $attendance->branch_id = $branchId;
        }

        $attendance->save();

        return $attendance;
    }

    protected function recordLocationHistoryAndCurrentLocation(
        Staff $staff,
        User $user,
        Carbon $capturedAt,
        ?float $latitude,
        ?float $longitude,
        ?string $locationAddress,
        bool $locationMissing,
        string $locationStatus,
        string $loginSource
    ): void {
        // Prevent duplicate history entry for the exact same staff & timestamp (e.g. repeated offline sync)
        $alreadyLogged = StaffLocationLog::where('staff_id', $staff->id)
            ->where('logged_at', $capturedAt)
            ->exists();

        if (!$alreadyLogged) {
            StaffLocationLog::create([
                'staff_id' => $staff->id,
                'user_id' => $user->id,
                'branch_id' => $staff->branch_id ?? $user->branch_id ?? 1,
                'logged_at' => $capturedAt,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'location_address' => $locationAddress,
                'location_missing' => $locationMissing,
                'location_status' => $locationStatus,
                'login_source' => $loginSource,
            ]);
        }

        if ($staff->current_location_updated_at === null || $capturedAt->greaterThanOrEqualTo($staff->current_location_updated_at)) {
            $staff->forceFill([
                'current_latitude' => $latitude,
                'current_longitude' => $longitude,
                'current_location_address' => $locationAddress,
                'current_location_missing' => $locationMissing,
                'current_location_updated_at' => $capturedAt,
            ])->save();
        }
    }

    /**
     * Reuse a previously resolved address for the same coordinates (~1m precision) to avoid redundant API calls.
     */
    protected function findCachedAddress(float $latitude, float $longitude): ?string
    {
        $latMin = round($latitude, 5) - 0.00001;
        $latMax = round($latitude, 5) + 0.00001;
        $lngMin = round($longitude, 5) - 0.00001;
        $lngMax = round($longitude, 5) + 0.00001;

        $cachedLog = StaffLocationLog::whereNotNull('location_address')
            ->where('location_address', '!=', '')
            ->whereBetween('latitude', [$latMin, $latMax])
            ->whereBetween('longitude', [$lngMin, $lngMax])
            ->latest('logged_at')
            ->value('location_address');

        if ($cachedLog) {
            return $cachedLog;
        }

        return StaffAttendance::withoutGlobalScopes()
            ->whereNotNull('location_address')
            ->where('location_address', '!=', '')
            ->whereBetween('latitude', [$latMin, $latMax])
            ->whereBetween('longitude', [$lngMin, $lngMax])
            ->latest('id')
            ->value('location_address');
    }

    public function resolveStoredLocationAddress(float $latitude, float $longitude): ?string
    {
        return $this->findCachedAddress($latitude, $longitude)
            ?? $this->reverseGeocodeNominatim($latitude, $longitude);
    }

    protected function distanceInMeters(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $earthRadius = 6371000;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);

        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
    }

    /**
     * Best-effort reverse geocoding for a readable place name (business/landmark, area, city).
     */
    protected function resolveReadableAddress(float $latitude, float $longitude): ?string
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        $googleKey = config('services.google_maps.key') ?: env('GOOGLE_MAPS_API_KEY');
        if (!empty($googleKey)) {
            $googlePlace = $this->reverseGeocodeGoogle($latitude, $longitude, $googleKey);
            if ($googlePlace !== null) {
                return $googlePlace;
            }
        }

        return $this->reverseGeocodeNominatim($latitude, $longitude);
    }

    protected function reverseGeocodeGoogle(float $latitude, float $longitude, string $apiKey): ?string
    {
        try {
            $response = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => $latitude . ',' . $longitude,
                'key' => $apiKey,
                'language' => 'en',
            ]);

            if (!$response->successful() || $response->json('status') !== 'OK') {
                return null;
            }

            $results = $response->json('results', []);
            if (!is_array($results) || empty($results)) {
                return null;
            }

            $placeName = null;
            $streetOrArea = null;
            $city = null;

            foreach ($results as $result) {
                $types = $result['types'] ?? [];
                $components = $result['address_components'] ?? [];

                if (!$placeName && (in_array('point_of_interest', $types, true) || in_array('establishment', $types, true))) {
                    $placeName = $components[0]['long_name'] ?? null;
                }

                foreach ($components as $comp) {
                    $compTypes = $comp['types'] ?? [];
                    $name = $comp['long_name'] ?? null;
                    if (!$name) {
                        continue;
                    }
                    if (!$streetOrArea && (in_array('route', $compTypes, true) || in_array('sublocality_level_1', $compTypes, true) || in_array('neighborhood', $compTypes, true))) {
                        $streetOrArea = $name;
                    }
                    if (!$city && (in_array('locality', $compTypes, true) || in_array('administrative_area_level_2', $compTypes, true))) {
                        $city = $name;
                    }
                }
            }

            $parts = $this->uniquePlaceParts([$placeName, $streetOrArea, $city]);
            if (!empty($parts)) {
                return mb_substr(implode(', ', $parts), 0, 500);
            }

            $formatted = $results[0]['formatted_address'] ?? null;
            return is_string($formatted) && trim($formatted) !== '' ? mb_substr(trim($formatted), 0, 500) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function reverseGeocodeNominatim(float $latitude, float $longitude): ?string
    {
        try {
            if (app()->runningUnitTests() || !Cache::add('nominatim:reverse-geocode-rate-limit', true, 1)) {
                return null;
            }

            $request = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'CrimpersSalonPOS/1.0',
                    'Accept-Language' => 'en',
                ]);
            $caBundle = $this->nominatimCaBundlePath();
            if ($caBundle) {
                $request = $request->withOptions(['verify' => $caBundle]);
            }

            $response = $request->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $latitude,
                'lon' => $longitude,
                'zoom' => 18,
                'addressdetails' => 1,
            ]);

            if (!$response->successful()) {
                Log::warning('Nominatim reverse geocoding returned an unsuccessful status.', [
                    'status' => $response->status(),
                ]);
                return null;
            }

            $data = $response->json();
            if (!is_array($data)) {
                return null;
            }

            $addr = is_array($data['address'] ?? null) ? $data['address'] : [];

            $placeName = $data['name']
                ?? $addr['amenity']
                ?? $addr['shop']
                ?? $addr['building']
                ?? $addr['office']
                ?? $addr['mall']
                ?? $addr['leisure']
                ?? $addr['tourism']
                ?? null;

            $streetOrArea = $addr['road']
                ?? $addr['neighbourhood']
                ?? $addr['suburb']
                ?? $addr['residential']
                ?? $addr['quarter']
                ?? null;

            $city = $addr['city']
                ?? $addr['town']
                ?? $addr['village']
                ?? $addr['municipality']
                ?? $addr['county']
                ?? null;

            $parts = $this->uniquePlaceParts([$placeName, $streetOrArea, $city]);
            if (!empty($parts)) {
                return mb_substr(implode(', ', $parts), 0, 500);
            }

            $displayName = $data['display_name'] ?? null;
            if (is_string($displayName) && trim($displayName) !== '') {
                return mb_substr(trim($displayName), 0, 500);
            }
        } catch (\Throwable $e) {
            Log::warning('Nominatim reverse geocoding failed.', [
                'exception' => get_class($e),
            ]);
        }

        return null;
    }

    protected function nominatimCaBundlePath(): ?string
    {
        $paths = [
            config('services.nominatim.ca_bundle'),
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $paths[] = dirname(PHP_BINARY, 2)
                . DIRECTORY_SEPARATOR . 'apache'
                . DIRECTORY_SEPARATOR . 'bin'
                . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt';
        }

        foreach ($paths as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * @param  array<int, ?string>  $candidates
     * @return array<int, string>
     */
    protected function uniquePlaceParts(array $candidates): array
    {
        $parts = [];
        $seen = [];

        foreach ($candidates as $candidate) {
            $trimmed = trim((string) $candidate);
            if ($trimmed === '') {
                continue;
            }
            $key = mb_strtolower($trimmed);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $parts[] = $trimmed;
        }

        return $parts;
    }
}
