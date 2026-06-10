<?php

// --- CAPA DE DOMINIO ---
// Representa los datos puros de mi negocio y sus reglas esenciales
class Product {
    public function __construct(
        public readonly ?int   $id, // Puede ser nulo al crearse antes de ir a la DB
        public readonly string $name,
        public readonly float  $price
    ) {}
}

// --- CAPA DE INFRAESTRUCTURA ---
// Se encarga de la comunicación directa con tecnologías externas (Base de datos)
class ProductRepository {
    private PDO $db;

    public function __construct() {
        $this->db = new PDO('mysql:host=localhost;dbname=tienda', 'root', '');
    }

    public function findAll(): array {
        $rows = $this->db->query("SELECT * FROM products")->fetchAll();
        $products = [];
        foreach ($rows as $row) {
            $products[] = new Product($row['id'], $row['name'], (float)$row['price']);
        }
        return $products;
    }

    public function save(Product $product): void {
        $stmt = $this->db->prepare("INSERT INTO products (name, price) VALUES (:name, :price)");
        $stmt->execute([
            'name' => $product->name,
            'price' => $product->price
        ]);
    }
}

// --- CAPA DE APLICACIÓN ---
// Contiene los casos de uso; coordina las reglas de negocio específicas de la acción
class CreateProductUseCase {
    public function __construct(private ProductRepository $repo) {}

    public function execute(string $name, float $price): void {
        // Validación obligatoria del caso de uso
        if ($price <= 0) {
            throw new Exception("El precio debe ser mayor a 0.");
        }

        // Instancio la entidad del dominio con los datos validados
        $product = new Product(null, $name, $price);

        // Le ordeno a la infraestructura que guarde la entidad
        $this->repo->save($product);
    }
}

// --- CAPA DE PRESENTACIÓN ---
// Recibe las peticiones del usuario o cliente y entrega una respuesta
class ProductController {
    public function store(array $data): array {
        // Instancio y conecto las dependencias necesarias
        $repo = new ProductRepository();
        $useCase = new CreateProductUseCase($repo);

        try {
            // Ejecuto la acción pasando los datos de la petición
            $useCase->execute($data['name'], (float)$data['price']);
            return ['status' => 'success', 'message' => 'Producto creado con éxito'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}