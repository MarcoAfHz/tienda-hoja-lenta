<?php

namespace App\Form;

use App\Entity\Categoria;
use App\Entity\Producto;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Constraints as Assert;

class ProductoType extends AbstractType
{
    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, ['empty_data' => '', 'label' => 'Nombre'])
            ->add('categoria', EntityType::class, [
                'label' => 'Categoría',
                'class' => Categoria::class,
                'placeholder' => 'Elige una categoría',
                'query_builder' => fn ($repo) => $repo->createQueryBuilder('c')->orderBy('c.orden'),
            ])
            ->add('slug', TextType::class, ['empty_data' => '', 
                'label' => 'Dirección en la tienda',
                'required' => false,
                'help' => 'Se genera a partir del nombre si lo dejas vacío.',
            ])
            ->add('resumen', TextType::class, ['empty_data' => '', 'label' => 'Resumen', 'help' => 'Una línea para las tarjetas del catálogo.'])
            ->add('descripcion', TextareaType::class, ['empty_data' => '', 'label' => 'Descripción', 'attr' => ['rows' => 5]])
            ->add('origen', TextType::class, ['label' => 'Origen', 'required' => false])
            ->add('notasCata', TextType::class, ['label' => 'Notas de cata', 'required' => false])
            ->add('formato', TextType::class, ['empty_data' => '', 'label' => 'Formato', 'attr' => ['placeholder' => 'Lata de 100 g']])
            ->add('preparacion', TextType::class, ['label' => 'Preparación', 'required' => false, 'attr' => ['placeholder' => '80 °C · 2 min · 3 g por taza']])
            // El usuario escribe euros y la entidad guarda céntimos.
            ->add('precioCentimos', MoneyType::class, ['label' => 'Precio (IVA incluido)', 'currency' => 'EUR', 'divisor' => 100, 'input' => 'integer'])
            ->add('iva', ChoiceType::class, ['label' => 'IVA', 'choices' => Producto::TIPOS_IVA])
            ->add('stock', IntegerType::class, ['label' => 'Unidades en stock', 'attr' => ['min' => 0]])
            ->add('ilustracion', ChoiceType::class, ['label' => 'Dibujo si no hay foto', 'choices' => Producto::ILUSTRACIONES])
            ->add('color', ColorType::class, ['label' => 'Color'])
            ->add('imagen', FileType::class, [
                'label' => 'Foto',
                'mapped' => false,
                'required' => false,
                'help' => 'JPG, PNG o WebP de hasta 2 MB.',
                'constraints' => [new Assert\Image(maxSize: '2M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Sube una imagen JPG, PNG o WebP.')],
            ])
            ->add('destacado', CheckboxType::class, ['label' => 'Destacado en portada', 'required' => false])
            ->add('activo', CheckboxType::class, ['label' => 'A la venta', 'required' => false]);

        // Antes de validar: si no se escribió la dirección, se genera desde el nombre.
        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $evento): void {
            /** @var Producto $producto */
            $producto = $evento->getData();
            if (trim($producto->getSlug()) === '' && $producto->getNombre() !== '') {
                $producto->setSlug($this->slugger->slug($producto->getNombre())->lower()->toString());
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Producto::class]);
    }
}
