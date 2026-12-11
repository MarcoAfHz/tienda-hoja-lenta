<?php

namespace App\DataFixtures;

use App\Entity\Categoria;
use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use App\Entity\Producto;
use App\Entity\Usuario;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Datos de demostración: catálogo de una tienda de té, clientes y tres semanas de pedidos.
 */
class AppFixtures extends Fixture
{
    public const PASSWORD_DEMO = 'demo1234';

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly string $directorioImagenes,
        #[Autowire('%kernel.project_dir%/fixtures/fotos')]
        private readonly string $directorioFotosDemo,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Semilla fija: los datos salen iguales cada vez que se cargan.
        mt_srand(7);

        $categorias = [];
        foreach ([
            ['Té verde', 'te-verde', 'Japoneses y chinos, de vapor o tostados. Suaves, vegetales y con mucho umami.'],
            ['Té negro', 'te-negro', 'Totalmente oxidados: maltosos, especiados o ahumados. Los de siempre, bien hechos.'],
            ['Infusiones', 'infusiones', 'Sin teína, para cualquier hora. Plantas de la Alpujarra y mezclas de la casa.'],
            ['Accesorios', 'accesorios', 'Teteras, tazas y todo lo necesario para preparar el té como se merece.'],
        ] as $orden => [$nombre, $slug, $descripcion]) {
            $categorias[$slug] = new Categoria($nombre, $slug, $descripcion, $orden);
            $manager->persist($categorias[$slug]);
        }

        $productos = [];
        foreach ($this->catalogo() as $datos) {
            $producto = (new Producto())
                ->setCategoria($categorias[$datos[0]])
                ->setNombre($datos[1])
                ->setSlug($datos[2])
                ->setResumen($datos[3])
                ->setDescripcion($datos[4])
                ->setOrigen($datos[5])
                ->setNotasCata($datos[6])
                ->setFormato($datos[7])
                ->setPreparacion($datos[8])
                ->setPrecioCentimos($datos[9])
                ->setIva($datos[0] === 'accesorios' ? 21 : 10)
                ->setStock($datos[10])
                ->setIlustracion($datos[11])
                ->setColor($datos[12])
                ->setDestacado($datos[13]);
            $this->copiarFoto($producto);
            $manager->persist($producto);
            $productos[] = $producto;
        }

        $this->usuario($manager, 'admin@hojalenta.test', 'Carmen Ruiz', ['ROLE_ADMIN']);
        $lucia = $this->usuario($manager, 'cliente@hojalenta.test', 'Lucía Fernández', []);
        $clientes = [$lucia];
        foreach (['Daniel Ortega', 'Marta Salas', 'Jorge Navarro', 'Irene Campos', 'Pablo Vidal', 'Nuria Benítez'] as $nombre) {
            $email = strtolower(str_replace(['í', 'á', 'é', ' '], ['i', 'a', 'e', '.'], $nombre)).'@correo.test';
            $clientes[] = $this->usuario($manager, $email, $nombre, []);
        }
        $manager->flush();

        $this->pedidos($manager, $clientes, $productos);
    }

    /**
     * Las fotos de demostración están en fixtures/fotos con el slug como nombre.
     * Se copian a la carpeta de subidas, igual que si se hubieran subido desde el panel.
     */
    private function copiarFoto(Producto $producto): void
    {
        $origen = $this->directorioFotosDemo.'/'.$producto->getSlug().'.jpg';
        if (!is_file($origen)) {
            return;
        }

        $nombre = $producto->getSlug().'.jpg';
        (new Filesystem())->copy($origen, $this->directorioImagenes.'/'.$nombre, true);
        $producto->setImagen($nombre);
    }

    /** @param list<string> $roles */
    private function usuario(ObjectManager $manager, string $email, string $nombre, array $roles): Usuario
    {
        $usuario = (new Usuario())->setEmail($email)->setNombre($nombre)->setRoles($roles);
        $usuario->setPassword($this->hasher->hashPassword($usuario, self::PASSWORD_DEMO));
        $manager->persist($usuario);

        return $usuario;
    }

    /**
     * Pedidos de las últimas tres semanas. Los más antiguos ya están entregados y los recientes
     * siguen pendientes. Se asigna el estado directamente porque son datos históricos.
     *
     * @param list<Usuario>  $clientes
     * @param list<Producto> $productos
     */
    private function pedidos(ObjectManager $manager, array $clientes, array $productos): void
    {
        $direcciones = [
            ['Calle Recogidas 14, 3.º B', '18005', 'Granada', 'Granada'],
            ['Calle Mayor 22, 1.º', '28013', 'Madrid', 'Madrid'],
            ['Avenida de la Constitución 8', '41004', 'Sevilla', 'Sevilla'],
            ['Calle Colón 31, 2.º A', '46004', 'Valencia', 'Valencia'],
            ['Calle Larios 5, 4.º', '29005', 'Málaga', 'Málaga'],
            ['Gran Vía 40, 5.º D', '48011', 'Bilbao', 'Bizkaia'],
            ['Paseo de Gracia 61, 2.º', '08007', 'Barcelona', 'Barcelona'],
        ];
        $vendibles = array_values(array_filter($productos, fn (Producto $p) => $p->getStock() > 0));
        $ahora = new \DateTimeImmutable();

        for ($i = 0; $i < 34; ++$i) {
            $cliente = $i < 3 ? $clientes[0] : $clientes[mt_rand(1, count($clientes) - 1)];
            $direccion = new DireccionEnvio();
            [$direccion->direccion, $direccion->codigoPostal, $direccion->ciudad, $direccion->provincia] = $direcciones[array_search($cliente, $clientes, true) % count($direcciones)];
            $direccion->nombre = $cliente->getNombre();
            $direccion->telefono = sprintf('6%08d', mt_rand(10000000, 99999999));

            // Los tres pedidos de Lucía (la cliente de la demo): uno de hace 18 días, uno de hace 4 y uno de hoy.
            $diasAtras = match ($i) { 0 => 18, 1 => 4, 2 => 0, default => mt_rand(0, 20) };
            $fecha = $ahora->modify(sprintf('-%d days', $diasAtras))->setTime(mt_rand(8, 21), mt_rand(0, 59));
            if ($fecha > $ahora) {
                $fecha = $ahora->modify('-30 minutes');
            }

            $metodo = $i === 2 || mt_rand(1, 10) <= 6 ? Pedido::TRANSFERENCIA : Pedido::CONTRA_REEMBOLSO;
            $pedido = new Pedido($cliente, $direccion, $metodo, mt_rand(1, 6) === 1 ? 'Si no estoy, dejar en conserjería.' : null, $fecha);

            $elegidos = (array) array_rand($vendibles, mt_rand(1, 4));
            foreach ($elegidos as $indice) {
                $pedido->agregarLinea($vendibles[$indice], mt_rand(1, 3));
            }

            $manager->persist($pedido);
            $manager->flush();
            $pedido->asignarNumero();

            $estado = match (true) {
                $i === 0 || $diasAtras >= 8 => 'entregado',
                $i === 1 || $diasAtras >= 4 => 'enviado',
                $i === 2 => 'pendiente_pago',
                $diasAtras >= 2 => 'preparando',
                default => $metodo === Pedido::TRANSFERENCIA ? 'pendiente_pago' : 'preparando',
            };
            if ($i > 2 && mt_rand(1, 12) === 1) {
                $estado = 'cancelado';
            }

            $pedido->setEstado($estado);
            if ($estado !== 'pendiente_pago') {
                $pedido->registrarFecha($estado === 'cancelado' ? 'cancelado' : 'preparando', $fecha->modify('+3 hours'));
            }
            if (in_array($estado, ['enviado', 'entregado'], true)) {
                $pedido->registrarFecha('enviado', $fecha->modify('+1 day'));
            }
            if ($estado === 'entregado') {
                $pedido->registrarFecha('entregado', $fecha->modify('+3 days'));
            }
        }

        $manager->flush();
    }

    /**
     * [categoría, nombre, slug, resumen, descripción, origen, notas, formato, preparación, precio, stock, dibujo, color, destacado]
     *
     * @return list<array{string, string, string, string, string, ?string, ?string, string, ?string, int, int, string, string, bool}>
     */
    private function catalogo(): array
    {
        return [
            ['te-verde', 'Sencha de Shizuoka', 'sencha-de-shizuoka', 'El verde japonés de cada día: fresco, vegetal y ligeramente dulce.',
                "Hojas cocidas al vapor y enrolladas en agujas finas. La primera cosecha de primavera le da ese color verde intenso y un final dulce.\nAguanta dos o tres infusiones: la segunda, con agua un poco más caliente.",
                'Shizuoka, Japón', 'Vegetal, marino, dulce', 'Lata de 100 g', '75 °C · 2 min · 3 g por taza', 990, 42, 'lata', '#5e8a4c', true],
            ['te-verde', 'Gyokuro Asahi', 'gyokuro-asahi', 'Té de sombra: las plantas se cubren tres semanas antes de la cosecha.',
                "Al cubrir las plantas, la hoja produce más clorofila y aminoácidos. El resultado es un té denso, muy dulce y con un umami que recuerda al caldo.\nPrepáralo con poca agua y templada: se disfruta a sorbos pequeños.",
                'Uji, Japón', 'Umami, dulce, intenso', 'Lata de 50 g', '60 °C · 2 min · 4 g por taza', 1650, 14, 'lata', '#3f6b3a', false],
            ['te-verde', 'Matcha ceremonial de Uji', 'matcha-ceremonial-uji', 'Polvo de tencha molido en piedra para batir con chasen.',
                "Calidad ceremonial, para tomar solo con agua. Tamízalo antes para que no queden grumos y bátelo en zigzag hasta que salga espuma fina.\nTambién funciona en latte, aunque para eso tienes opciones más económicas.",
                'Uji, Japón', 'Cremoso, umami, cacao blanco', 'Lata de 30 g', '80 °C · batir 30 s · 2 g por cuenco', 1990, 4, 'lata', '#7aa24d', true],
            ['te-verde', 'Gunpowder perla', 'gunpowder-perla', 'Hojas enrolladas en bolitas que se abren en la tetera.',
                "Un clásico chino tostado en sartén. Es la base del té moruno: con hierbabuena fresca y azúcar queda perfecto.\nSolo, sale tostado y con un punto ahumado.",
                'Zhejiang, China', 'Tostado, ahumado suave', 'Bolsa de 100 g', '80 °C · 3 min · 3 g por taza', 590, 60, 'bolsa', '#6f8a3f', false],
            ['te-verde', 'Verde con hierbabuena', 'verde-con-hierbabuena', 'Gunpowder y hierbabuena seca: el té moruno de toda la vida.',
                "Nuestra mezcla para té moruno. Lleva gunpowder y hierbabuena en hoja, sin aromas añadidos.\nCon un poco de azúcar y servido desde alto, como en Granada.",
                null, 'Hierbabuena, fresco, vegetal', 'Bolsa de 100 g', '85 °C · 4 min · 3 g por taza', 650, 35, 'bolsa', '#4e8f6a', false],
            ['te-negro', 'Assam Halmari', 'assam-halmari', 'Negro con cuerpo y notas de malta. Admite leche sin perder carácter.',
                "Hoja partida con muchas puntas doradas de un jardín del valle del Brahmaputra. Para el desayuno, solo o con un chorro de leche.",
                'Assam, India', 'Malta, miel, robusto', 'Lata de 100 g', '95 °C · 4 min · 3 g por taza', 890, 28, 'lata', '#8a3b25', true],
            ['te-negro', 'Darjeeling primera cosecha', 'darjeeling-primera-cosecha', 'El «champán de los tés»: ligero, floral y con notas de moscatel.',
                "Cosecha de marzo en las laderas del Himalaya. Es un negro poco oxidado, casi a medio camino del oolong.\nTómalo sin leche y sin pasarte de tiempo, que amarga.",
                'Darjeeling, India', 'Moscatel, floral, fresco', 'Lata de 50 g', '90 °C · 3 min · 2,5 g por taza', 1290, 12, 'lata', '#b0693a', false],
            ['te-negro', 'Earl Grey con bergamota', 'earl-grey-bergamota', 'Té negro de Ceilán con aceite natural de bergamota italiana.',
                "Usamos aceite esencial de bergamota de Calabria, no aroma sintético. La base es un Ceilán de altura que aguanta bien la leche.",
                'Mezcla de la casa', 'Bergamota, cítrico, floral', 'Bolsa de 100 g', '95 °C · 3 min · 3 g por taza', 690, 50, 'bolsa', '#5b5f8a', true],
            ['te-negro', 'Lapsang Souchong', 'lapsang-souchong', 'Hojas secadas sobre fuego de pino: el té ahumado por excelencia.',
                "Muy ahumado, con notas de resina. O te encanta o no lo soportas. Prueba a usarlo para marinar carne o en un caldo.",
                'Fujian, China', 'Ahumado, resina, pino', 'Bolsa de 100 g', '95 °C · 3 min · 3 g por taza', 790, 3, 'bolsa', '#4a3a33', false],
            ['te-negro', 'Chai especiado', 'chai-especiado', 'Assam con canela, cardamomo, jengibre y clavo, para hacer con leche.',
                "Hiérvelo cinco minutos en mitad agua y mitad leche, con azúcar o miel al gusto. Así se toma en la India.",
                'Mezcla de la casa', 'Canela, cardamomo, jengibre', 'Bolsa de 100 g', '95 °C · 5 min · 4 g por taza', 750, 33, 'bolsa', '#b5552e', true],
            ['infusiones', 'Rooibos con vainilla', 'rooibos-vainilla', 'Arbusto rojo sudafricano con vainilla natural. Sin teína.',
                "Dulce y redondo, ideal para después de cenar. No amarga aunque te olvides de él en la taza.",
                'Cederberg, Sudáfrica', 'Vainilla, miel, sin teína', 'Bolsa de 100 g', '95 °C · 6 min · 3 g por taza', 590, 45, 'bolsa', '#b84a2f', true],
            ['infusiones', 'Manzanilla de la Alpujarra', 'manzanilla-alpujarra', 'Flor entera recogida a mano en la Alpujarra granadina.',
                "Nada que ver con la de sobre: flor entera, amarilla y muy aromática. Recolección de primavera de un pequeño productor de Trevélez.",
                'Alpujarra, Granada', 'Floral, manzana, miel', 'Bolsa de 50 g', '95 °C · 5 min · 2 g por taza', 450, 38, 'bolsa', '#c9a227', false],
            ['infusiones', 'Hierbaluisa y jengibre', 'hierbaluisa-jengibre', 'Limonera fresca con un punto picante de jengibre.',
                "Hojas enteras de hierbaluisa con trocitos de jengibre seco. Buena fría también: infusiona el doble de cantidad y añade hielo.",
                'Mezcla de la casa', 'Limón, jengibre, fresco', 'Bolsa de 80 g', '95 °C · 5 min · 2 g por taza', 550, 26, 'bolsa', '#8fa63a', false],
            ['infusiones', 'Frutos rojos con hibisco', 'frutos-rojos-hibisco', 'Hibisco, escaramujo y frutos rojos deshidratados. Color rubí.',
                "Ácida y afrutada, sin teína. En verano, fría con unas hojas de menta.",
                'Mezcla de la casa', 'Frambuesa, ácido, afrutado', 'Bolsa de 100 g', '95 °C · 8 min · 4 g por taza', 590, 0, 'bolsa', '#a8324a', false],
            ['infusiones', 'Poleo menta', 'poleo-menta', 'Poleo silvestre de Sierra Nevada. Digestivo y muy aromático.',
                "El de toda la vida, pero en hoja entera. Recolectado en el entorno de Sierra Nevada.",
                'Sierra Nevada, Granada', 'Mentolado, fresco', 'Bolsa de 50 g', '95 °C · 5 min · 2 g por taza', 490, 30, 'bolsa', '#3f8f7a', false],
            ['accesorios', 'Tetera de hierro fundido', 'tetera-hierro-fundido', 'Tetsubin esmaltada por dentro, con filtro de acero. 0,8 litros.',
                "Mantiene el calor mucho tiempo. Esmaltada por dentro, así que no se oxida, pero no la pongas al fuego ni en el lavavajillas.",
                null, null, 'Tetera de 0,8 L', null, 3990, 9, 'tetera', '#3d4a4f', false],
            ['accesorios', 'Taza de gres esmaltado', 'taza-gres-esmaltado', 'Hecha a mano en un taller de Úbeda. 250 ml, cada una es distinta.',
                "Gres esmaltado en verde de cobre. Apta para lavavajillas y microondas. Al ser artesanal, el esmalte varía de una a otra.",
                'Úbeda, Jaén', null, 'Taza de 250 ml', null, 1490, 22, 'taza', '#4f7a5a', true],
            ['accesorios', 'Tetera de cristal con filtro', 'tetera-cristal-filtro', 'Borosilicato resistente al calor y filtro de acero. 1 litro.',
                "Para ver cómo se abren las hojas. El filtro llega hasta el fondo, así que sirve también para poca cantidad.",
                null, null, 'Tetera de 1 L', null, 2490, 15, 'tetera', '#6f9aa3', true],
            ['accesorios', 'Cuenco para matcha', 'cuenco-matcha', 'Chawan de cerámica con el fondo ancho para batir bien.',
                "El fondo plano y amplio deja mover el chasen en zigzag sin salpicar. Esmalte crema con el borde tostado.",
                null, null, 'Cuenco de 400 ml', null, 2290, 7, 'taza', '#c2a27a', false],
            ['accesorios', 'Lata hermética', 'lata-hermetica', 'Doble tapa para conservar el té lejos de la luz y la humedad.',
                "El té se estropea con la luz, el aire y los olores. Esta lata de doble tapa lo guarda en buenas condiciones durante meses. Caben 100 g de té verde.",
                null, null, 'Lata de 200 ml', null, 890, 40, 'lata', '#2e3a33', false],
        ];
    }
}
