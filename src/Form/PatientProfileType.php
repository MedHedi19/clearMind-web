<?php

namespace App\Form;

use App\Entity\Patient;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PatientProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $randomId = rand(100000, 999999);

        $builder
            ->add('id', HiddenType::class, [
                'data' => $randomId,
                'attr' => ['id' => 'random-id-' . $randomId],
            ])
            ->add('patient_id', HiddenType::class, [
                'data' => $randomId,
                'attr' => ['id' => 'random-id-' . $randomId],
            ])
            ->add('full_name', TextType::class, [
                'label' => 'Full Name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('gender', ChoiceType::class, [
                'label' => 'Gender',
                'choices' => [
                    'Male' => 'male',
                    'Female' => 'female',
                    'Other' => 'other',
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('mobile_number', TextType::class, [
                'label' => 'Mobile Number',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('address', TextareaType::class, [
                'label' => 'Address',
                'attr' => ['class' => 'form-control', 'rows' => 3],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['class' => 'form-control', 'rows' => 3],
            ])
            ->add('diagnosis', TextType::class, [
                'label' => 'Diagnosis',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('treatment', TextType::class, [
                'label' => 'Treatment',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('specialized', TextType::class, [
                'label' => 'Specialized',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => [
                    'Active' => 'active',
                    'Inactive' => 'inactive',
                    'Pending' => 'pending',
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('price', TextType::class, [
                'label' => 'Price',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('password', PasswordType::class, [
                'label' => 'Password',
                'required' => true,
                'mapped' => true,
                'attr' => ['class' => 'form-control', 'autocomplete' => 'new-password'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Patient::class,
        ]);
    }
}
