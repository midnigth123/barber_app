<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('media_url')) {
    /**
     * Resolve protected tenant-scoped URL for employee biometric & attendance photos.
     */
    function media_url(?string $storedPath): string
    {
        $storedPath = trim((string) ($storedPath ?? ''));
        if ($storedPath === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', ltrim($storedPath, '/'));
        foreach (['private/faces/', 'uploads/faces/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return base_url('admin/media/faces/' . basename($normalized));
            }
        }
        foreach (['private/attendance/', 'uploads/attendance/'] as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                return base_url('admin/media/attendance/' . basename($normalized));
            }
        }

        return base_url($normalized);
    }
}
