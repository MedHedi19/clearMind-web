<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Appointment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private int $id;

    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer", unique: true)]
    private int $appointment_id;

    #[ORM\Column(type: "bigint")]
    private string $patient_id;

    #[ORM\Column(type: "string", length: 100)]
    private string $name;

    #[ORM\Column(type: "string", length: 50)]
    private string $gender;

    #[ORM\Column(type: "string", length: 200)]
    private string $description;

    #[ORM\Column(type: "string", length: 255)]
    private string $diagnosis;

    #[ORM\Column(type: "string", length: 255)]
    private string $treatment;

    #[ORM\Column(type: "bigint")]
    private string $mobile_number;

    #[ORM\Column(type: "string", length: 500)]
    private string $address;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date_modify;

    #[ORM\Column(type: "date", nullable: true)]
    private ?\DateTimeInterface $date_delete = null;

    #[ORM\Column(type: "string", length: 50)]
    private string $status;

    #[ORM\Column(type: "string", length: 50)]
    private string $doctor;

    #[ORM\Column(type: "string", length: 100)]
    private string $specialized;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $schedule;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $value): void
    {
        $this->id = $value;
    }

    public function getAppointment_id(): int
    {
        return $this->appointment_id;
    }

    public function setAppointment_id(int $value): void
    {
        $this->appointment_id = $value;
    }

    public function getPatient_id(): string
    {
        return $this->patient_id;
    }

    public function setPatient_id(string $value): void
    {
        $this->patient_id = $value;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $value): void
    {
        $this->name = $value;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $value): void
    {
        $this->gender = $value;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $value): void
    {
        $this->description = $value;
    }

    public function getDiagnosis(): string
    {
        return $this->diagnosis;
    }

    public function setDiagnosis(string $value): void
    {
        $this->diagnosis = $value;
    }

    public function getTreatment(): string
    {
        return $this->treatment;
    }

    public function setTreatment(string $value): void
    {
        $this->treatment = $value;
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

    public function getDoctor(): string
    {
        return $this->doctor;
    }

    public function setDoctor(string $value): void
    {
        $this->doctor = $value;
    }

    public function getSpecialized(): string
    {
        return $this->specialized;
    }

    public function setSpecialized(string $value): void
    {
        $this->specialized = $value;
    }

    public function getSchedule(): \DateTimeInterface
    {
        return $this->schedule;
    }

    public function setSchedule(\DateTimeInterface $value): void
    {
        $this->schedule = $value;
    }
}