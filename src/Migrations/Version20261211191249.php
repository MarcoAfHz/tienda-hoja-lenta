<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211191249 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE categoria (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, slug VARCHAR(80) NOT NULL, descripcion VARCHAR(255) NOT NULL, orden INT NOT NULL, UNIQUE INDEX UNIQ_4E10122D989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE linea_pedido (id INT AUTO_INCREMENT NOT NULL, nombre_producto VARCHAR(120) NOT NULL, precio_unitario_centimos INT NOT NULL, iva INT NOT NULL, cantidad INT NOT NULL, pedido_id INT NOT NULL, producto_id INT DEFAULT NULL, INDEX IDX_183C31654854653A (pedido_id), INDEX IDX_183C31657645698E (producto_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pedido (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(20) DEFAULT NULL, estado VARCHAR(20) NOT NULL, metodo_pago VARCHAR(20) NOT NULL, notas VARCHAR(255) DEFAULT NULL, subtotal_centimos INT NOT NULL, envio_centimos INT NOT NULL, total_centimos INT NOT NULL, creado_en DATETIME NOT NULL, confirmado_en DATETIME DEFAULT NULL, enviado_en DATETIME DEFAULT NULL, entregado_en DATETIME DEFAULT NULL, cancelado_en DATETIME DEFAULT NULL, envio_nombre VARCHAR(120) NOT NULL, envio_direccion VARCHAR(200) NOT NULL, envio_codigo_postal VARCHAR(5) NOT NULL, envio_ciudad VARCHAR(80) NOT NULL, envio_provincia VARCHAR(80) NOT NULL, envio_telefono VARCHAR(20) NOT NULL, cliente_id INT NOT NULL, UNIQUE INDEX UNIQ_C4EC16CEF55AE19E (numero), INDEX IDX_C4EC16CE265DE1E3 (estado), INDEX IDX_C4EC16CEDE734E51 (cliente_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE producto (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(120) NOT NULL, slug VARCHAR(140) NOT NULL, resumen VARCHAR(160) NOT NULL, descripcion LONGTEXT NOT NULL, origen VARCHAR(80) DEFAULT NULL, notas_cata VARCHAR(120) DEFAULT NULL, formato VARCHAR(60) NOT NULL, preparacion VARCHAR(80) DEFAULT NULL, precio_centimos INT NOT NULL, iva INT NOT NULL, stock INT NOT NULL, activo TINYINT NOT NULL, destacado TINYINT NOT NULL, ilustracion VARCHAR(10) NOT NULL, color VARCHAR(7) NOT NULL, imagen VARCHAR(120) DEFAULT NULL, creado_en DATETIME NOT NULL, categoria_id INT NOT NULL, UNIQUE INDEX UNIQ_A7BB0615989D9B62 (slug), INDEX IDX_A7BB0615ABCB151C2AF69AD5 (activo, destacado), INDEX IDX_A7BB06153397707A (categoria_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE usuario (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nombre VARCHAR(120) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, creado_en DATETIME NOT NULL, UNIQUE INDEX UNIQ_2265B05DE7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE linea_pedido ADD CONSTRAINT FK_183C31654854653A FOREIGN KEY (pedido_id) REFERENCES pedido (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE linea_pedido ADD CONSTRAINT FK_183C31657645698E FOREIGN KEY (producto_id) REFERENCES producto (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE pedido ADD CONSTRAINT FK_C4EC16CEDE734E51 FOREIGN KEY (cliente_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE producto ADD CONSTRAINT FK_A7BB06153397707A FOREIGN KEY (categoria_id) REFERENCES categoria (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE linea_pedido DROP FOREIGN KEY FK_183C31654854653A');
        $this->addSql('ALTER TABLE linea_pedido DROP FOREIGN KEY FK_183C31657645698E');
        $this->addSql('ALTER TABLE pedido DROP FOREIGN KEY FK_C4EC16CEDE734E51');
        $this->addSql('ALTER TABLE producto DROP FOREIGN KEY FK_A7BB06153397707A');
        $this->addSql('DROP TABLE categoria');
        $this->addSql('DROP TABLE linea_pedido');
        $this->addSql('DROP TABLE pedido');
        $this->addSql('DROP TABLE producto');
        $this->addSql('DROP TABLE usuario');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
