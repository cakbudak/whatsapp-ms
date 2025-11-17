<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="whatsapp_template")
 */
class WhatsappTemplate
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
    private $name;

    /**
     * @ORM\Column(type="string", length=20)
     */
    private $category;

    /**
     * @ORM\Column(type="string", length=10)
     */
    private $language;

    /**
     * @ORM\Column(type="json")
     */
    private $components_json;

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): self
    {
        $this->category = $category;

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(string $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function getComponentsJson()
    {
        return $this->components_json;
    }

    public function setComponentsJson($components_json): self
    {
        $this->components_json = $components_json;

        return $this;
    }
}
