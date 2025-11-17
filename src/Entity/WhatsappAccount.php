<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="whatsapp_account")
 */
class WhatsappAccount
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
    private $team_id;

    /**
     * @ORM\Column(type="integer", nullable=true)
     */
    private $app_id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $meta_business_account_id;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $meta_waba_id;

    /**
     * @ORM\Column(type="text")
     */
    private $access_token;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $phone_number_id;

    /**
     * @ORM\Column(type="string", length=20)
     */
    private $status;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $webhook_verify_token;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $webhook_secret;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTeamId(): ?int
    {
        return $this->team_id;
    }

    public function setTeamId(int $team_id): self
    {
        $this->team_id = $team_id;

        return $this;
    }

    public function getAppId(): ?int
    {
        return $this->app_id;
    }

    public function setAppId(?int $app_id): self
    {
        $this->app_id = $app_id;

        return $this;
    }

    public function getMetaBusinessAccountId(): ?string
    {
        return $this->meta_business_account_id;
    }

    public function setMetaBusinessAccountId(?string $meta_business_account_id): self
    {
        $this->meta_business_account_id = $meta_business_account_id;

        return $this;
    }

    public function getMetaWabaId(): ?string
    {
        return $this->meta_waba_id;
    }

    public function setMetaWabaId(?string $meta_waba_id): self
    {
        $this->meta_waba_id = $meta_waba_id;

        return $this;
    }

    public function getAccessToken(): ?string
    {
        return $this->access_token;
    }

    public function setAccessToken(string $access_token): self
    {
        $this->access_token = $access_token;

        return $this;
    }

    public function getPhoneNumberId(): ?string
    {
        return $this->phone_number_id;
    }

    public function setPhoneNumberId(?string $phone_number_id): self
    {
        $this->phone_number_id = $phone_number_id;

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

    public function getWebhookVerifyToken(): ?string
    {
        return $this->webhook_verify_token;
    }

    public function setWebhookVerifyToken(?string $webhook_verify_token): self
    {
        $this->webhook_verify_token = $webhook_verify_token;

        return $this;
    }

    public function getWebhookSecret(): ?string
    {
        return $this->webhook_secret;
    }

    public function setWebhookSecret(?string $webhook_secret): self
    {
        $this->webhook_secret = $webhook_secret;

        return $this;
    }
}
