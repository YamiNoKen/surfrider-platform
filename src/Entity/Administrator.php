<?php

namespace App\\Entity;

use Doctrine\\ORM\\Mapping as ORM;

#[ORM\\Entity]
#[ORM\\Table(name: 'administrator')]
class Administrator extends User
{
    public function getRoles(): array
    {
        return array_values(array_unique([...parent::getRoles(), self::ROLE_ADMIN]));
    }
}
