<?php

namespace App\Form;

use App\Entity\DireccionEnvio;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DireccionEnvioType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, ['empty_data' => '', 'label' => 'Nombre y apellidos', 'attr' => ['autocomplete' => 'name']])
            ->add('direccion', TextType::class, ['empty_data' => '', 'label' => 'Dirección', 'attr' => ['autocomplete' => 'street-address', 'placeholder' => 'Calle, número, piso']])
            ->add('codigoPostal', TextType::class, ['empty_data' => '', 'label' => 'Código postal', 'attr' => ['autocomplete' => 'postal-code', 'inputmode' => 'numeric', 'maxlength' => 5]])
            ->add('ciudad', TextType::class, ['empty_data' => '', 'label' => 'Población', 'attr' => ['autocomplete' => 'address-level2']])
            ->add('provincia', TextType::class, ['empty_data' => '', 'label' => 'Provincia', 'attr' => ['autocomplete' => 'address-level1']])
            ->add('telefono', TelType::class, ['empty_data' => '', 'label' => 'Teléfono', 'attr' => ['autocomplete' => 'tel'], 'help' => 'Solo lo usa el repartidor.']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DireccionEnvio::class]);
    }
}
