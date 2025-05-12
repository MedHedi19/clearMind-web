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
    

    #[ORM\Column(type: "string", length: 500)]
    private string $image;

    #[ORM\Column(type: "string", length: 50)]
    private string $gender;

    #[ORM\Column(type: "date")]
    private \DateTimeInterface $date;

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
}


