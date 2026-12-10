<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class OrganizationContext
{
    public const SESSION_KEY = 'active_organization_id';

    /**
     * Resolve the active organization ID used to scope queries for the current user.
     * Returns null when no scoping should be applied (e.g. Superadmin viewing All Organizations,
     * or unauthenticated/legacy user without an assigned organization).
     */
    public static function activeId(): ?int
    {
        if (!Auth::check()) {
            return null;
        }

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $headerOrg = request()?->header('X-Organization-Id');
            if ($headerOrg !== null && $headerOrg !== '') {
                return (int) $headerOrg > 0 ? (int) $headerOrg : null;
            }

            if (app()->bound('session') && session()->has(self::SESSION_KEY)) {
                $sessionOrg = session(self::SESSION_KEY);
                return ($sessionOrg !== null && (int) $sessionOrg > 0) ? (int) $sessionOrg : null;
            }

            return null;
        }

        return $user->organization_id ? (int) $user->organization_id : null;
    }

    /**
     * Resolve the organization ID to assign when creating a new record.
     */
    public static function resolveForCreate(): ?int
    {
        $active = self::activeId();
        if ($active !== null) {
            return $active;
        }

        if (Auth::check() && Auth::user()->organization_id) {
            return (int) Auth::user()->organization_id;
        }

        return null;
    }

    /**
     * Persist the selected organization ID in session for Superadmin switching.
     */
    public static function setActiveId(?int $organizationId): void
    {
        if ($organizationId !== null && $organizationId > 0) {
            session([self::SESSION_KEY => $organizationId]);
        } else {
            session()->forget(self::SESSION_KEY);
        }
    }
}
