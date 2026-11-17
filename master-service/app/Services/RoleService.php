<?php

namespace App\Services;

use App\Models\MsRole;
use Illuminate\Http\Request;

class RoleService
{
    public function index(Request $request)
    {
        $query = MsRole::query();

        if ($request->filled('exclude_with_code')) {
            $excludedCodes = array_filter(array_map('trim', explode(',', $request->exclude_with_code)));

            if (! empty($excludedCodes)) {
                $query->whereNotIn('code', $excludedCodes);
            }
        }

        return $query->get();
    }
}
