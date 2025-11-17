<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="whatsapp_phone_number")
 */
class WhatsappPhoneNumber
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="integer")
     */
    private $whatsapp_account_id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $meta_phone_number_id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $display_phone_number;

    /**
     * @ORM\Column(type="boolean")
     */
    private $is_default;

    /**
     * @ORM\Column(type="string", length=20)
     */
    private $status;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWhatsappAccountId(): ?int
    {
        return $this->whatsapp_account_id;
    }

    public function setWhatsappAccountId(int $whatsapp_account_id): self
    {
        $this->whatsapp_account_id = $whatsapp_account_id;

        return $this;
    }

    public function getMetaPhoneNumberId(): ?string
    {
        return $this->meta_phone_number_id;
    }

    public function setMetaPhoneNumberId(string $meta_phone_number_id): self
    {
        $this->meta_phone_number_id = $meta_phone_number_id;

        return $this;
    }

    public function getDisplayPhoneNumber(): ?string
    {
        return $this->display_phone_number;
    }

    public function setDisplayPhoneNumber(string $display_phone_number): self
    {
        $this->display_phone_number = $display_phone_number;

        return $this;
    }

    public function isIsDefault(): ?bool
    {
        return $this->is_default;
    }

    public function setIsDefault(bool $is_default): self
    {
        $this->is_default = $is_default;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }
}
