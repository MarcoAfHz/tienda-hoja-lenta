<?php

namespace App\Form;

use App\Entity\Pedido;
use App\Form\Model\DatosCompra;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CompraType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('direccion', DireccionEnvioType::class, ['label' => false])
            ->add('metodoPago', ChoiceType::class, [
                'label' => 'Forma de pago',
                'choices' => Pedido::METODOS_PAGO,
                'expanded' => true,
            ])
            ->add('notas', TextareaType::class, [
                'label' => 'Notas para el repartidor',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Opcional. Por ejemplo: dejar en conserjería.'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DatosCompra::class, 'csrf_token_id' => 'compra']);
    }
}
