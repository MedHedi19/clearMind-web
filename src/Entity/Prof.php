<?php

namespace App\Entity;

use App\Repository\ProfRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Prof
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
   
    #[ORM\Column(type: "integer")]
    private int $prof_id;

    #[ORM\Column(type: "string", length: 100)]
    private string $email;

    #[ORM\Column(type: "string", length: 100)]
    private string $username;

    #[ORM\Column(type: "string", length: 100)]
    private string $password;

    #[ORM\Column(type: "string", length: 100, nullable: true)]
    private ?string $full_name = null;

     #[ORM\Column(type: "string", length: 500, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: "string", length: 50)]
    private string $gender;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date;

    #[ORM\Column(type: "string", length: 50)]
    private string $status;

    
    #[ORM\Column(type: "date", nullable: true)]
    private ?\DateTimeInterface $modify_date = null;

    #[ORM\Column(type: "date", nullable: true)]
    private ?\DateTimeInterface $delete_date = null;

    #[ORM\Column(type: "bigint")]
    private string $mobile_number;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProf_id()
    {
        return $this->prof_id;
    }

    public function setProf_id($value)
    {
        $this->prof_id = $value;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail($value)
    {
        $this->email = $value;
    }

    public function getUsername()
    {
        return $this->username;
    }

    public function setUsername($value)
    {
        $this->username = $value;
    }

    public function getPassword()
    {
        return $this->password;
    }

    public function setPassword($value)
    {
        $this->password = $value;
    }

    public function getFull_name(): ?string
    {
        return $this->full_name;
    }
    
    public function setFull_name($value)
    {
        $this->full_name = $value;
    }

    public function getImage()
    {
        return $this->image;
    }

    public function setImage($value)
    {
        $this->image = $value;
    }

    public function getGender()
    {
        return $this->gender;
    }

    public function setGender($value)
    {
        $this->gender = $value;
    }

    public function getDate()
    {
        return $this->date;
    }

    public function setDate($value)
    {
        $this->date = $value;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus($value)
    {
        $this->status = $value;
    }

    public function getModify_date(): ?\DateTimeInterface
    {
        return $this->modify_date;
    }

    public function setModify_date(?\DateTimeInterface $value)
    {
        $this->modify_date = $value;
    }

    public function getDelete_date(): ?\DateTimeInterface
    {
        return $this->delete_date;
    }

    public function setDelete_date(?\DateTimeInterface $value)
    {
        $this->delete_date = $value;
    }

    public function getMobile_number()
    {
        return $this->mobile_number;
    }

    public function setMobile_number($value)
    {
        $this->mobile_number = $value;
    }
}