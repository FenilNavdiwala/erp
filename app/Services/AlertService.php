<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Motor;
use App\Models\User;
use App\Models\WorkshopAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AlertService
{
    public function syncFor(User $user): void
    {
        if ($user->isSuperAdmin() || ($user->hasRole(['admin', 'supervisor', 'storekeeper']) && $user->hasAnyPermission(['materials.view', 'materials.inward', 'materials.issue', 'materials.manage']))) {
            $this->syncLowStock($user);
        }
        if ($user->isSuperAdmin() || ($user->hasRole(['admin', 'supervisor']) && $user->hasPermission('motors.view'))) {
            $this->syncOverdue($user, false);
        } elseif ($user->hasRole('technician') && $user->hasPermission('motors.view')) {
            $this->syncOverdue($user, true);
        }
        if ($user->isSuperAdmin() || ($user->hasRole(['admin', 'supervisor', 'dispatch']) && $user->hasAnyPermission(['dispatch.record', 'dispatch.view']))) {
            $this->syncReady($user);
        }
    }

    public function motorReady(Motor $motor): void
    {
        $motor->loadMissing('customer');
        $this->notifyCustomerReady($motor);

        $staff = User::where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['superadmin', 'admin', 'supervisor', 'dispatch']))
            ->get()
            ->filter(fn (User $u) => $u->isSuperAdmin() || $u->hasAnyPermission(['dispatch.record', 'dispatch.view']));

        foreach ($staff as $user) {
            $this->upsert(
                $user,
                'motor_ready',
                'motor-' . $motor->id,
                "Motor {$motor->motor_id} is ready",
                "{$motor->make} for {$motor->customer?->name} can be dispatched.",
                url('/dispatch')
            );
        }
    }

    private function notifyCustomerReady(Motor $motor): void
    {
        if ($motor->ready_notified_at || $motor->status !== 'READY_FOR_DISPATCH') {
            return;
        }

        $customer = $motor->customer;
        $message = "Motor {$motor->motor_id} ({$motor->make}) is ready for collection at " . config('erp.company_name') . '.';

        if ($customer?->email) {
            $this->sendMail($customer->email, "Motor {$motor->motor_id} is ready", $message);
        }
        if ($customer?->phone) {
            $this->sendSms($customer->phone, $message);
        }

        $motor->ready_notified_at = now();
        $motor->save();
    }

    private function syncLowStock(User $user): void
    {
        $keys = [];
        $materials = Material::where('is_active', true)->where('reorder_level', '>', 0)->with('lots')->get();
        foreach ($materials as $material) {
            $stock = (float) $material->lots->where('is_active', true)->sum('current_weight');
            if ($stock > (float) $material->reorder_level) {
                continue;
            }
            $key = 'stock-' . $material->id;
            $keys[] = $key;
            $this->upsert(
                $user,
                'low_stock',
                $key,
                "Low stock: {$material->name}",
                "{$material->name} is at {$stock} {$material->unit}. Reorder level is {$material->reorder_level}.",
                url('/materials')
            );
        }
        $this->clearMissing($user, 'low_stock', $keys);
    }

    private function syncOverdue(User $user, bool $onlyAssigned): void
    {
        $query = Motor::query()
            ->whereNotIn('status', ['DISPATCHED', 'CANCELLED'])
            ->whereNotNull('promised_date')
            ->whereDate('promised_date', '<', today())
            ->with('customer');

        if ($onlyAssigned) {
            $query->whereHas('jobCard', function ($q) use ($user) {
                $q->where('assigned_technician_id', $user->id)
                    ->orWhere('dismantling_technician_id', $user->id);
            });
        }

        $keys = [];
        foreach ($query->get() as $motor) {
            $key = 'due-' . $motor->id;
            $keys[] = $key;
            $promised = $motor->promised_date?->format('d/m/Y');
            $this->upsert(
                $user,
                'overdue_job',
                $key,
                "Promised date missed: {$motor->motor_id}",
                "{$motor->customer?->name} was promised {$promised}. Current stage: {$motor->status}.",
                url('/motors/' . $motor->id)
            );
        }
        $this->clearMissing($user, 'overdue_job', $keys);
    }

    private function syncReady(User $user): void
    {
        $motors = Motor::where('status', 'READY_FOR_DISPATCH')->with('customer')->get();
        $keys = [];
        foreach ($motors as $motor) {
            $this->notifyCustomerReady($motor);
            $key = 'motor-' . $motor->id;
            $keys[] = $key;
            $this->upsert(
                $user,
                'motor_ready',
                $key,
                "Motor {$motor->motor_id} is ready",
                "{$motor->make} for {$motor->customer?->name} can be dispatched.",
                url('/dispatch')
            );
        }
        $this->clearMissing($user, 'motor_ready', $keys);
    }

    private function upsert(User $user, string $type, string $key, string $title, string $body, string $link): void
    {
        $alert = WorkshopAlert::firstOrCreate(
            ['user_id' => $user->id, 'dedupe_key' => $key],
            ['type' => $type, 'title' => $title, 'body' => $body, 'link' => $link]
        );

        if ($alert->wasRecentlyCreated && $user->phone) {
            $this->sendSms($user->phone, $title . ' — ' . $body);
        }

        if (!$alert->emailed_at && $user->email && $this->sendMail($user->email, $title, $body)) {
            $alert->emailed_at = now();
            $alert->save();
        }
    }

    private function clearMissing(User $user, string $type, array $keys): void
    {
        $query = WorkshopAlert::where('user_id', $user->id)->where('type', $type)->whereNull('read_at');
        if ($keys === []) {
            $query->delete();
            return;
        }
        $query->whereNotIn('dedupe_key', $keys)->delete();
    }

    private function sendMail(string $email, string $subject, string $body): bool
    {
        try {
            Mail::raw($body, function ($message) use ($email, $subject) {
                $message->to($email)->subject($subject);
            });
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }

    private function sendSms(string $phone, string $message): void
    {
        $url = env('SMS_WEBHOOK_URL');
        if (!$url) {
            Log::info('SMS waiting for SMS_WEBHOOK_URL', ['to' => $phone, 'message' => $message]);
            return;
        }

        try {
            Http::timeout(8)->post($url, ['to' => $phone, 'message' => $message]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
