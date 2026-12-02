<?php

namespace App\Services\Attendance;

use App\Models\Attendance;

final class ScanResult
{
    private function __construct(
        public readonly string $status,          // done | refused | noop
        public readonly string $message,
        public readonly ?string $action = null,  // in | out
        public readonly ?Attendance $attendance = null,
        public readonly ?string $reason = null,
        public readonly ?int $distance = null,
    ) {}

    public static function done(string $action, Attendance $attendance, string $message): self
    {
        return new self('done', $message, $action, $attendance);
    }

    public static function refused(string $reason, string $message, ?int $distance = null): self
    {
        return new self('refused', $message, reason: $reason, distance: $distance);
    }

    public static function noop(string $message): self
    {
        return new self('noop', $message);
    }

    public function ok(): bool
    {
        return $this->status === 'done';
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
            'action' => $this->action,
            'reason' => $this->reason,
            'distance' => $this->distance,
        ];
    }
}
