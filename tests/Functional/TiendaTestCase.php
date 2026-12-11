<?php

namespace App\Tests\Functional;

use App\Entity\Categoria;
use App\Entity\DireccionEnvio;
use App\Entity\Pedido;
use App\Entity\Producto;
use App\Entity\Usuario;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Base de los tests funcionales: esquema limpio en cada test, una categoría y tres usuarios.
 */
abstract class TiendaTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected Categoria $categoria;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $schema = new SchemaTool($this->em);
        $schema->dropDatabase();
        $schema->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->categoria = new Categoria('Té verde', 'te-verde', 'Tés verdes.');
        $this->em->persist($this->categoria);

        foreach (['admin@test.com' => ['ROLE_ADMIN'], 'ana@test.com' => [], 'luis@test.com' => []] as $email => $roles) {
            $usuario = (new Usuario())->setEmail($email)->setNombre(ucfirst(strtok($email, '@')).' Prueba')->setRoles($roles);
            $usuario->setPassword(static::getContainer()->get('security.user_password_hasher')->hashPassword($usuario, 'secreto123'));
            $this->em->persist($usuario);
        }
        $this->em->flush();
    }

    protected function usuario(string $email): Usuario
    {
        return $this->em->getRepository(Usuario::class)->findOneBy(['email' => $email]);
    }

    protected function entrarComo(string $email): Usuario
    {
        $usuario = $this->usuario($email);
        $this->client->loginUser($usuario);

        return $usuario;
    }

    protected function crearProducto(string $nombre = 'Sencha', int $stock = 10, int $precio = 990, bool $activo = true, bool $destacado = false): Producto
    {
        $producto = (new Producto())
            ->setCategoria($this->categoria)
            ->setNombre($nombre)
            ->setSlug(strtolower(str_replace(' ', '-', $nombre)))
            ->setResumen('Resumen de '.$nombre)
            ->setDescripcion('Descripción')
            ->setFormato('Lata de 100 g')
            ->setPrecioCentimos($precio)
            ->setStock($stock)
            ->setActivo($activo)
            ->setDestacado($destacado);
        $this->em->persist($producto);
        $this->em->flush();

        return $producto;
    }

    // Pedido guardado directamente en la base de datos, para probar lo que pasa después de comprar.
    protected function crearPedido(Usuario $cliente, Producto $producto, int $cantidad = 1, string $estado = 'pendiente_pago'): Pedido
    {
        $direccion = new DireccionEnvio();
        $direccion->nombre = $cliente->getNombre();
        $direccion->direccion = 'Calle Mayor 1';
        $direccion->codigoPostal = '18001';
        $direccion->ciudad = 'Granada';
        $direccion->provincia = 'Granada';
        $direccion->telefono = '600111222';

        $pedido = new Pedido($cliente, $direccion, Pedido::TRANSFERENCIA, null, new \DateTimeImmutable());
        $pedido->agregarLinea($producto, $cantidad);
        $producto->descontarStock($cantidad);
        $pedido->setEstado($estado);
        $this->em->persist($pedido);
        $this->em->flush();
        $pedido->asignarNumero();
        $this->em->flush();

        return $pedido;
    }

    protected function anadirAlCarrito(Producto $producto, int $cantidad = 1): void
    {
        $this->client->request('GET', '/tienda/'.$producto->getSlug());
        $this->client->submitForm('Añadir al carrito', ['cantidad' => $cantidad]);
    }

    protected function colaAsync(): InMemoryTransport
    {
        return static::getContainer()->get('messenger.transport.async');
    }

    protected function recargar(object $entidad): object
    {
        $this->em->clear();

        return $this->em->find($entidad::class, $entidad->getId());
    }
}
