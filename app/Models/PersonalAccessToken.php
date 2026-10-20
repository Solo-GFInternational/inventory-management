<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum's API token model, moved into the security schema.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $table = 'security.personal_access_tokens';
}
