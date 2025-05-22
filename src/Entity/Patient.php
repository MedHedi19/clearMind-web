<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

#[ORM\Entity]
#[ORM\Table(name: 'patient')]
class Patient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'bigint')]
    private string $patient_id;

    #[ORM\Column(type: 'string', length: 100)]
    private string $password;

    #[ORM\Column(type: 'string', length: 100)]
    private string $full_name;

    #[ORM\Column(type: 'string', length: 100)]
    private string $gender;

    #[ORM\Column(type: 'bigint')]
    private string $mobile_number;

    #[ORM\Column(type: 'string', length: 200)]
    private string $address;

    #[ORM\Column(type: 'string', length: 500)]
    private string $image;

    #[ORM\Column(type: 'string', length: 200)]
    private string $description;

    #[ORM\Column(type: 'string', length: 200)]
    private string $diagnosis;

    #[ORM\Column(type: 'string', length: 200)]
    private string $treatment;

    #[ORM\Column(type: 'string', length: 100)]
    private string $doctor;

    #[ORM\Column(type: 'string', length: 100)]
    private string $specialized;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $date;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $date_modify;

    #[ORM\Column(type: 'date')]
    private \DateTimeInterface $date_delete;

    #[ORM\Column(type: 'string', length: 100)]
    private string $status;

    #[ORM\Column(type: 'string', length: 50)]
    private string $first_time;

    #[ORM\Column(type: 'string', length: 255)]
    private string $status_pay;

    #[ORM\Column(type: 'string', length: 100)]
    private string $price;

    

    // Add One-to-Many relationship with Cours
    #[ORM\OneToMany(targetEntity: Cours::class, mappedBy: 'patient')]
    private Collection $courses;

    public function __construct()
    {
        $this->courses = new ArrayCollection();
    }

    // Existing getters and setters...

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId($value): self
    {
        $this->id = $value;
        return $this;
    }

    public function getPatientId(): string
    {
        return $this->patient_id;
    }

    public function setPatientId(string $value): self
    {
        $this->patient_id = $value;
        return $this;
    }

   

   
  

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $value): self
    {
        $this->password = $value;
        return $this;
    }

    public function getFull_name(): string
    {
        return $this->full_name;
    }

    public function setFull_name(string $value): self
    {
        $this->full_name = $value;
        return $this;
    }

    public function getGender(): string
    {
        return $this->gender;
    }

    public function setGender(string $value): self
    {
        $this->gender = $value;
        return $this;
    }

    public function getMobileNumber(): string
    {
        return $this->mobile_number;
    }

    public function setMobileNumber(string $value): self
    {
        $this->mobile_number = $value;
        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $value): self
    {
        $this->address = $value;
        return $this;
    }

    public function getImage(): string
    {
        return $this->image;
    }

    public function setImage(string $value): self
    {
        $this->image = $value;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $value): self
    {
        $this->description = $value;
        return $this;
    }

    public function getDiagnosis(): string
    {
        return $this->diagnosis;
    }

    public function setDiagnosis(string $value): self
    {
        $this->diagnosis = $value;
        return $this;
    }

    public function getTreatment(): string
    {
        return $this->treatment;
    }

    public function setTreatment(string $value): self
    {
        $this->treatment = $value;
        return $this;
    }

    public function getDoctor(): string
    {
        return $this->doctor;
    }

    public function setDoctor(string $value): self
    {
        $this->doctor = $value;
        return $this;
    }

    public function getSpecialized(): string
    {
        return $this->specialized;
    }

    public function setSpecialized(string $value): self
    {
        $this->specialized = $value;
        return $this;
    }

    public function getDate(): \DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $value): self
    {
        $this->date = $value;
        return $this;
    }

    public function getDateModify(): \DateTimeInterface
    {
        return $this->date_modify;
    }

    public function setDateModify(\DateTimeInterface $value): self
    {
        $this->date_modify = $value;
        return $this;
    }

    public function getDateDelete(): \DateTimeInterface
    {
        return $this->date_delete;
    }

    public function setDateDelete(\DateTimeInterface $value): self
    {
        $this->date_delete = $value;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $value): self
    {
        $this->status = $value;
        return $this;
    }

   

    public function getStatusPay(): string
    {
        return $this->status_pay;
    }

    public function setStatusPay(string $value): self
    {
        $this->status_pay = $value;
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $value): self
    {
        $this->price = $value;
        return $this;
    }

    // Add methods for courses
    public function getCourses(): Collection
    {
        return $this->courses;
    }

    public function addCourse(Cours $course): self
    {
        if (!$this->courses->contains($course)) {
            $this->courses->add($course);
            $course->setPatient($this);
        }
        return $this;
    }

    public function removeCourse(Cours $course): self
    {
        if ($this->courses->removeElement($course)) {
            if ($course->getPatient() === $this) {
                $course->setPatient(null);
            }
        }
        return $this;
    }
}