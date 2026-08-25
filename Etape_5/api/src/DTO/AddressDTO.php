<?php

namespace App\DTO;

use App\Entity\Address;
use Symfony\Component\Serializer\Annotation\Groups;

class AddressDTO
{
    #[Groups(['address:read'])]
    public int $id;

    #[Groups(['address:read'])]
    public string $street;

    #[Groups(['address:read'])]
    public string $postalCode;

    #[Groups(['address:read'])]
    public string $city;

    #[Groups(['address:read'])]
    public string $country;

    #[Groups(['address:read'])]
    public ?string $creationDate;

    #[Groups(['address:read'])]
    public ?string $updatedDate;

    #[Groups(['address:read'])]
    public UserDTO $user;

    public function __construct(Address $address)
    {
        $this->id = $address->getId();
        $this->street = $address->getStreet();
        $this->postalCode = $address->getPostalCode();
        $this->city = $address->getCity();
        $this->country = $address->getCountry();
        $this->creationDate = $address->getCreationDate()?->format('Y-m-d H:i:s');
        $this->updatedDate = $address->getUpdatedDate()?->format('Y-m-d H:i:s');
        $this->user = new UserDTO($address->getUser());
    }
}
