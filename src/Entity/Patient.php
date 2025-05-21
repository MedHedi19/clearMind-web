<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity]
class Patient implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    #[ORM\Accessor(getter: 'getId')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private string $patient_id;

    #[ORM\Column(type: 'string', length: 100)]
    private string $password;

    #[ORM\Column(type: 'string', length: 100)]
    private string $full_name;

    #[ORM\Column(type: 'string', length: 100)]
    private string $gender;

    #[ORM\Column(type: 'string', length: 20)]
    private string $mobile_number;

    #[ORM\Column(type: 'string', length: 200)]
    private string $address;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $diagnosis = null;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $treatment = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $doctor = null;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $specialized = null;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $date;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $date_modify;

    #[ORM\Column(type: 'date', nullable: true)]
    private ?\DateTimeInterface $date_delete = null;

    #[ORM\Column(type: 'string', length: 100)]
    private string $status;

    #[ORM\Column(type: 'string', length: 50)]
    private string $first_time;

    #[ORM\Column(type: 'string', length: 255)]
    private string $status_pay;

    #[ORM\Column(type: 'string', length: 100)]
    private string $price;

    // Getters and Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPatientId(): string
    {
        return $this->patient_id;
    }

    public function setPatientId(string $patient_id): void
    {
        $this->patient_id = $patient_id;
    }
   

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getFullName(): string
    {
        return $this->full_name;
    }

    public function setFullName(string $full_name): void
    {
        $this->full_name = $full_name;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $gender): void
    {
        $this->gender = $gender;
    }

    public function getMobileNumber(): string
    {
        return $this->mobile_number;
    }

    public function setMobileNumber(string $mobile_number): void
    {
        $this->mobile_number = $mobile_number;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): void
    {
        $this->address = $address;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getDiagnosis(): ?string
    {
        return $this->diagnosis;
    }

    public function setDiagnosis(?string $diagnosis): void
    {
        $this->diagnosis = $diagnosis;
    }

    public function getTreatment(): ?string
    {
        return $this->treatment;
    }

    public function setTreatment(?string $treatment): void
    {
        $this->treatment = $treatment;
    }

    public function getDoctor(): ?string
    {
        return $this->doctor;
    }

    public function setDoctor(?string $doctor): void
    {
        $this->doctor = $doctor;
    }

    public function getSpecialized(): ?string
    {
        return $this->specialized;
    }

    public function setSpecialized(?string $specialized): void
    {
        $this->specialized = $specialized;
    }

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): void
    {
        $this->date = $date;
    }

    public function getDateModify(): \DateTimeInterface
    {
        return $this->date_modify;
    }

    public function setDateModify(\DateTimeInterface $date_modify): void
    {
        $this->date_modify = $date_modify;
    }

    public function getDateDelete(): ?\DateTimeInterface
    {
        return $this->date_delete;
    }

    public function setDateDelete(?\DateTimeInterface $date_delete): void
    {
        $this->date_delete = $date_delete;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getFirstTime(): string
    {
        return $this->first_time;
    }

    public function setFirstTime(string $first_time): void
    {
        $this->first_time = $first_time;
    }

    public function getStatusPay(): string
    {
        return $this->status_pay;
    }

    public function setStatusPay(string $status_pay): void
    {
        $this->status_pay = $status_pay;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): void
    {
        $this->price = $price;
    }

    // UserInterface methods
    public function getRoles(): array
    {
        return ['ROLE_PATIENT'];
    }

    public function getUserIdentifier(): string
    {
        return $this->patient_id;
    }

    public function eraseCredentials(): void
    {
        // Clear sensitive data if needed (e.g., temporary plain-text password)
    }
}