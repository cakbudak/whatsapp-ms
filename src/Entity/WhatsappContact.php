<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: "whatsapp_contact")]
class WhatsappContact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private $id;

    #[ORM\Column(type: "integer")]
    private $team_id;

    #[ORM\Column(type: "integer", nullable: true)]
    private $principal_id;

    #[ORM\Column(type: "string", length: 255)]
    private $wa_id;

    #[ORM\Column(type: "string", length: 255)]
    private $display_name;

    #[ORM\Column(type: "string", length: 20)]
    private $opt_in_status;

    #[ORM\Column(type: "datetime", nullable: true)]
    private $last_interaction_at;

    #[ORM\Column(type: "string", length: 500, nullable: true)]
    private $profile_photo_url;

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

    public function getPrincipalId(): ?int
    {
        return $this->principal_id;
    }

    public function setPrincipalId(?int $principal_id): self
    {
        $this->principal_id = $principal_id;

        return $this;
    }

    public function getWaId(): ?string
    {
        return $this->wa_id;
    }

    public function setWaId(string $wa_id): self
    {
        $this->wa_id = $wa_id;

        return $this;
    }

    public function getDisplayName(): ?string
    {
        return $this->display_name;
    }

    public function setDisplayName(string $display_name): self
    {
        $this->display_name = $display_name;

        return $this;
    }

    public function getOptInStatus(): ?string
    {
        return $this->opt_in_status;
    }

    public function setOptInStatus(string $opt_in_status): self
    {
        $this->opt_in_status = $opt_in_status;

        return $this;
    }

    public function getLastInteractionAt(): ?\DateTimeInterface
    {
        return $this->last_interaction_at;
    }

    public function setLastInteractionAt(?\DateTimeInterface $last_interaction_at): self
    {
        $this->last_interaction_at = $last_interaction_at;

        return $this;
    }

    public function getProfilePhotoUrl(): ?string
    {
        return $this->profile_photo_url;
    }

    public function setProfilePhotoUrl(?string $profile_photo_url): self
    {
        $this->profile_photo_url = $profile_photo_url;

        return $this;
    }
}
