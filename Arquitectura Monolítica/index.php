<?php
// index.php — Todo en un solo archivo/proyecto

class BlogApp {
    private PDO $db;

    public function __construct() {
        $this->db = new PDO('mysql:host=localhost;dbname=blog', 'root', '');
    }

    // UI: Renderiza HTML
    public function render($posts): void {
        foreach ($posts as $post) {
            echo "<h2>{$post['title']}</h2>";
            echo "<p>{$post['body']}</p>";
        }
    }

    // Lógica de negocio
    public function getPublishedPosts(): array {
        $posts = $this->fetchFromDb();
        return array_filter($posts, fn($p) => $p['status'] === 'published');
    }

    // [NUEVO] Crear un post con validación
    public function createPost(string $title, string $body): void {
        // Validación
        if (empty(trim($title)) || strlen($title) > 100) {
            throw new Exception("Error de validación: El título no puede estar vacío ni superar los 100 caracteres.");
        }

        // Inserción segura
        $stmt = $this->db->prepare('INSERT INTO posts (title, body, status) VALUES (:title, :body, :status)');
        $stmt->execute([
            'title' => $title,
            'body' => $body,
            'status' => 'published'
        ]);
    }

    // [NUEVO] Eliminar un post por ID
    public function deletePost(int $id): void {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    // Acceso a datos
    private function fetchFromDb(): array {
        return $this->db->query('SELECT * FROM posts')->fetchAll();
    }
}