<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Patient
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: "AUTO")]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 50)]
    private string $patient_id;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(type: "string", length: 100)]
    private string $full_name;

    #[ORM\Column(type: "string", length: 100)]
    private string $gender;

    #[ORM\Column(type: "bigint")]
    private string $mobile_number;

    #[ORM\Column(type: "string", length: 200)]
    private string $address;

    #[ORM\Column(type: "string", length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: "string", length: 200, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: "string", length: 200, nullable: true)]
    private ?string $diagnosis = null;

    #[ORM\Column(type: "string", length: 200, nullable: true)]
    private ?string $treatment = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $doctor = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $specialized = null;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date_modify;

    #[ORM\Column(type: "date", nullable: true)]
    private ?\DateTimeInterface $date_delete = null;

    #[ORM\Column(type: "string", length: 100)]
    private string $status;

    #[ORM\Column(type: "string", length: 50, nullable: true)]
    private ?string $first_time = null;

    #[ORM\Column(type: "string", length: 255, nullable: true)]
    private ?string $status_pay = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $price = null;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $email = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $value): void
    {
        $this->id = $value;
    }

    public function getPatient_id(): string
    {
        return $this->patient_id;
    }

    public function setPatient_id(string $value): void
    {
        $this->patient_id = $value;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $value): void
    {
        $this->password = $value;
    }

    public function getFull_name(): string
    {
        return $this->full_name;
    }

    public function setFull_name(string $value): void
    {
        $this->full_name = $value;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $value): void
    {
        $this->gender = $value;
    }

    public function getMobile_number(): string
    {
        return $this->mobile_number;
    }

    public function setMobile_number(string $value): void
    {
        $this->mobile_number = $value;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $value): void
    {
        $this->address = $value;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $value): void
    {
        $this->image = $value;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $value): void
    {
        $this->description = $value;
    }

    public function getDiagnosis(): ?string
    {
        return $this->diagnosis;
    }

    public function setDiagnosis(?string $value): void
    {
        $this->diagnosis = $value;
    }

    public function getTreatment(): ?string
    {
        return $this->treatment;
    }

    public function setTreatment(?string $value): void
    {
        $this->treatment = $value;
    }

    public function getDoctor(): ?string
    {
        return $this->doctor;
    }

    public function setDoctor(?string $value): void
    {
        $this->doctor = $value;
    }

    public function getSpecialized(): ?string
    {
        return $this->specialized;
    }

    public function setSpecialized(?string $value): void
    {
        $this->specialized = $value;
    }

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $value): void
    {
        $this->date = $value;
    }

    public function getDate_modify(): \DateTimeInterface
    {
        return $this->date_modify;
    }

    public function setDate_modify(\DateTimeInterface $value): void
    {
        $this->date_modify = $value;
    }

    public function getDate_delete(): ?\DateTimeInterface
    {
        return $this->date_delete;
    }

    public function setDate_delete(?\DateTimeInterface $value): void
    {
        $this->date_delete = $value;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $value): void
    {
        $this->status = $value;
    }

    public function getFirst_time(): ?string
    {
        return $this->first_time;
    }

    public function setFirst_time(?string $value): void
    {
        $this->first_time = $value;
    }

    public function getStatus_pay(): ?string
    {
        return $this->status_pay;
    }

    public function setStatus_pay(?string $value): void
    {
        $this->status_pay = $value;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $value): void
    {
        $this->price = $value;
    }
    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail(?string $value)
    {
        $this->email = $value;
    }
}