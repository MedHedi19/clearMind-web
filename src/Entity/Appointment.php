<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;


#[ORM\Entity]
class Appointment
{

    #[ORM\Id]
    #[ORM\Column(type: "integer")]
    private int $id;

    #[ORM\Column(type: "integer")]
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

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date_delete;

    #[ORM\Column(type: "string", length: 50)]
    private string $status;

    #[ORM\Column(type: "string", length: 50)]
    private string $doctor;

    #[ORM\Column(type: "string", length: 100)]
    private string $specialized;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $schedule;

    public function getId()
    {
        return $this->id;
    }

    public function setId($value)
    {
        $this->id = $value;
    }

    public function getAppointment_id()
    {
        return $this->appointment_id;
    }

    public function setAppointment_id($value)
    {
        $this->appointment_id = $value;
    }

    public function getPatient_id()
    {
        return $this->patient_id;
    }

    public function setPatient_id($value)
    {
        $this->patient_id = $value;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($value)
    {
        $this->name = $value;
    }

    public function getGender()
    {
        return $this->gender;
    }

    public function setGender($value)
    {
        $this->gender = $value;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($value)
    {
        $this->description = $value;
    }

    public function getDiagnosis()
    {
        return $this->diagnosis;
    }

    public function setDiagnosis($value)
    {
        $this->diagnosis = $value;
    }

    public function getTreatment()
    {
        return $this->treatment;
    }

    public function setTreatment($value)
    {
        $this->treatment = $value;
    }

    public function getMobile_number()
    {
        return $this->mobile_number;
    }

    public function setMobile_number($value)
    {
        $this->mobile_number = $value;
    }

    public function getAddress()
    {
        return $this->address;
    }

    public function setAddress($value)
    {
        $this->address = $value;
    }

    public function getDate()
    {
        return $this->date;
    }

    public function setDate($value)
    {
        $this->date = $value;
    }

    public function getDate_modify()
    {
        return $this->date_modify;
    }

    public function setDate_modify($value)
    {
        $this->date_modify = $value;
    }

    public function getDate_delete()
    {
        return $this->date_delete;
    }

    public function setDate_delete($value)
    {
        $this->date_delete = $value;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus($value)
    {
        $this->status = $value;
    }

    public function getDoctor()
    {
        return $this->doctor;
    }

    public function setDoctor($value)
    {
        $this->doctor = $value;
    }

    public function getSpecialized()
    {
        return $this->specialized;
    }

    public function setSpecialized($value)
    {
        $this->specialized = $value;
    }

    public function getSchedule()
    {
        return $this->schedule;
    }

    public function setSchedule($value)
    {
        $this->schedule = $value;
    }
}
