<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class WebauthnCredential extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'credential_id' => true,
        'credential_data' => true,
        'label' => true,
        'last_used_at' => true,
        'created_at' => true,
    ];
}
