<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Order
{
    #[ORM\Id, ORM\Column]
    private int $id = 1;
}

#[ORM\Embeddable]
class Money
{
    #[ORM\Column]
    private int $amount = 0;
}

#[ORM\MappedSuperclass]
class Auditable
{
    #[ORM\Column]
    private string $createdBy = '';
}

class Calculator
{
}
