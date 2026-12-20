<?php

namespace App\Service;

use App\Entity\Company;
use App\Repository\CompanyRepository;

/**
 * Returns the company managed by the current company representative.
 *
 * TEMPORARY: until the login (User entity and security) is merged, this returns the first
 * company in the database. When Member 3's security work lands, replace the body with
 * the logged-in user's company (for example $this->security->getUser()?->getCompany()).
 * Controllers and templates should only ever call get(), so nothing else has to change.
 */
class CurrentCompany
{
    public function __construct(private CompanyRepository $companies)
    {
    }

    public function get(): ?Company
    {
        return $this->companies->findOneBy([], ['id' => 'ASC']);
    }
}
