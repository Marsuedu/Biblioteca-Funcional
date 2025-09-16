<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class BookApiController extends Controller {

    public function index() {
        // Obtener los libros desde la API
        $genre = "science";

        $response = Http::get("https://openlibrary.org/subjects/{$genre}.json?limit=16");
        $books = $response->json()['works'];

        // Procesar los libros para incluir la portada
        $books = collect($books)->map(function ($book) {
            // Construir la URL de la portada, si existe
            if (isset($book['cover_id'])) {
                $book['cover_image'] = 'https://covers.openlibrary.org/b/id/' . $book['cover_id'] . '-L.jpg';
            } else {
                // Si no tiene portada, usar una imagen personalizada
                $book['cover_image'] = asset('images/no-cover.png');
            }

            return $book;
        });

        // Retornar los libros como respuesta JSON
        return response()->json([
            'books' => $books,
        ]);
    }


    // Obtiene libro seleccionado por genero
    public function view($genre) {

        $response = Http::get("https://openlibrary.org/subjects/{$genre}.json");
        $books = $response->json()['works'];

         // Procesar los libros para incluir la portada
        $books = collect($books)->map(function ($book) {
            // Construir la URL de la portada, si existe
            if (isset($book['cover_id'])) {
                $book['cover_image'] = 'https://covers.openlibrary.org/b/id/' . $book['cover_id'] . '-L.jpg';
            } else {
                // Si no tiene portada, usar una imagen personalizada
                $book['cover_image'] = asset('images/no-cover.png');
            }

            return $book;
        });

        return Inertia::render('LandingPage/Layouts/SubjectView', [
            'libros' => $books,
            'title' => $genre,
        ]);
    }

    
    // Obtiene libro seleccionado por id
    public function show($id) {
        // Asegúrate de eliminar el prefijo '/works/' si está presente
        $id = str_replace('/works/', '', $id);

        $response = Http::get("https://openlibrary.org/works/{$id}.json");
        $book = $response->json();

        if (!$book) {
            abort(404, 'Libro no encontrado');
        }

        return Inertia::render('LandingPage/Layouts/SelectedBook', [
            'book' => $book
        ]);
    }

    
    // Busca libros según el término ingresado
    public function search(Request $request)
    {
        // Validamos que el término no esté vacío
        $request->validate([
            'query' => 'required|string|min:3',
        ]);

        $query = $request->input('query');
        
        // Consulta a la API de Open Library para buscar libros
        $response = Http::get("https://openlibrary.org/search.json", [
            'q' => $query
        ]);
        
        $books = $response->json()['docs'];

        $books = collect($books)->map(function ($book) {
            if (isset($book['cover_i'])) {
                $book['cover_image'] = 'https://covers.openlibrary.org/b/id/' . $book['cover_i'] . '-L.jpg';
            } else {
                $book['cover_image'] = asset('images/no-cover.png');
            }

            return $book;
        });

        return Inertia::render('LandingPage/Layouts/SearchResults', [
            'books' => $books,
            'query' => $query,
        ]);
    }

    // Endpoint para búsqueda en vivo (JSON) por título/autor
    public function searchLive(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:2',
            'limit' => 'nullable|integer|min:1|max:20',
        ]);

        $q = $request->input('q');
        $limit = (int) ($request->input('limit', 8));

        // Llamada rápida a Open Library
        $response = Http::get('https://openlibrary.org/search.json', [
            'q' => $q,
            'limit' => $limit,
        ]);

        if (!$response->ok()) {
            return response()->json(['results' => [], 'error' => 'service_unavailable'], 503);
        }

        $docs = $response->json('docs') ?? [];

        $results = collect($docs)->map(function ($doc) {
            $key = $doc['key'] ?? '';
            $title = $doc['title'] ?? 'Sin título';
            $author = isset($doc['author_name'][0]) ? $doc['author_name'][0] : 'Autor desconocido';
            $cover = isset($doc['cover_i'])
                ? 'https://covers.openlibrary.org/b/id/' . $doc['cover_i'] . '-M.jpg'
                : asset('images/no-cover.png');
            return [
                'key' => $key,
                'id' => str_replace('/works/', '', $key),
                'title' => $title,
                'author' => $author,
                'cover' => $cover,
                'year' => $doc['first_publish_year'] ?? null,
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

}

