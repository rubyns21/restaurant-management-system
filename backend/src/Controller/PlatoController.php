<?php

namespace App\Controller;

use App\Entity\Plato;
use App\Entity\Categoria;
use App\Enum\DisponibilidadPlatoEnum;
use App\Enum\TipoPlatoEnum;
use App\Repository\PlatoRepository;
use App\Repository\CategoriaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/platos')]
class PlatoController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function list(Request $request, PlatoRepository $repo): JsonResponse
    {
        // Sacamos la categoría de la URL si el usuario ha filtrado en la carta
        $idCategoria = $request->query->get('categoria');

        // Por defecto solo queremos platos que no estén borrados o desactivados
        $criterios = [
            'activo' => true,
        ];

        if ($idCategoria) {
            $criterios['categoria'] = $idCategoria;
        }

        // Buscamos los platos con esos filtros de forma optimizada (evitando N+1)
        $platos = $repo->findAllWithCategoria($criterios);
        $data = [];

        foreach ($platos as $plato) {
            $data[] = [
                'id' => $plato['id'],
                'nombre' => $plato['nombre'],
                'precio' => $plato['precio'],
                'descripcion' => $plato['descripcion'],
                'tipo' => $plato['tipo'] instanceof \UnitEnum ? $plato['tipo']->value : $plato['tipo'],
                'disponibilidad' => $plato['disponibilidad'] instanceof \UnitEnum ? $plato['disponibilidad']->value : $plato['disponibilidad'],
                'activo' => (bool)$plato['activo'],
                'foto_url' => $plato['imagenUrl'],
                'categoria' => [
                    'id' => $plato['catId'],
                    'nombre' => $plato['catNombre'],
                ],
            ];
        }

        $response = $this->json($data);
        $response->setPublic();
        $response->setMaxAge(300); // Caché de 5 minutos en el navegador
        
        return $response;
    }

    #[Route('/{id}', methods: ['GET'])]
    public function detail(int $id, PlatoRepository $repo): JsonResponse
    {
        // Buscamos el plato por su ID que nos llega en la URL
        $plato = $repo->find($id);

        if (!$plato) {
            return $this->json(['error' => 'Plato no encontrado'], 404);
        }

        $ingredientes = [];
        $alergenosUnicos = [];

        // Vamos a sacar los alérgenos de cada ingrediente del plato
        // Así no tenemos que meterlos a mano uno por uno
        foreach ($plato->getIngredientes() as $ingrediente) {
            if ($ingrediente->isActivo()) {
                $ingredientes[] = [
                    'id' => $ingrediente->getId(),
                    'nombre' => $ingrediente->getNombre(),
                    'descripcion' => $ingrediente->getDescripcion(),
                ];

                foreach ($ingrediente->getAlergenos() as $alergeno) {
                    $alergenosUnicos[$alergeno->getId()] = [
                        'id' => $alergeno->getId(),
                        'nombre' => $alergeno->getNombre(),
                    ];
                }
            }
        }

        $data = [
            'id' => $plato->getId(),
            'nombre' => $plato->getNombre(),
            'precio' => $plato->getPrecio(),
            'descripcion' => $plato->getDescripcion(),
            'tipo' => $plato->getTipo()?->value,
            'disponibilidad' => $plato->getDisponibilidad()?->value,
            'activo' => $plato->isActivo(),
            'foto_url' => $plato->getImagenUrl(),
            'categoria' => [
                'id' => $plato->getCategoria()?->getId(),
                'nombre' => $plato->getCategoria()?->getNombre(),
                'descripcion' => $plato->getCategoria()?->getDescripcion(),
            ],
            'ingredientes' => $ingredientes,
            'alergenos' => array_values($alergenosUnicos),
        ];

        return $this->json($data);
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, CategoriaRepository $catRepo): JsonResponse
    {
        $data = $request->toArray();
        if (!isset($data['nombre'], $data['precio'])) {
            return $this->json(['error' => 'Nombre y precio obligatorios'], 400);
        }

        // Creamos un plato vacío y le vamos llenando los huecos
        $plato = new Plato();
        $plato->setNombre($data['nombre']);
        $plato->setPrecio((string)$data['precio']);
        $plato->setDescripcion($data['descripcion'] ?? null);
        $plato->setActivo(true);

        // Mapeamos el tipo a una categoría real de la base de datos
        // ID 1: Entrantes, ID 2: Hamburguesas, ID 3: Postres, ID 4: Bebidas
        $tipoStr = $data['tipo'] ?? 'PRINCIPAL';
        $tipoEnum = TipoPlatoEnum::from($tipoStr);
        $plato->setTipo($tipoEnum);

        $idCat = match($tipoEnum) {
            TipoPlatoEnum::ENTRANTE => 1,
            TipoPlatoEnum::POSTRE => 3,
            TipoPlatoEnum::BEBIDA => 4,
            TipoPlatoEnum::GUARNICION => 1, // Por ahora mapeamos a Entrantes o similar si no hay cat específica
            default => 2 // Hamburguesas
        };

        $categoria = $catRepo->find($idCat);
        if ($categoria) {
            $plato->setCategoria($categoria);
        }

        if (isset($data['disponibilidad'])) {
            $plato->setDisponibilidad(DisponibilidadPlatoEnum::from($data['disponibilidad']));
        }

        $em->persist($plato);
        $em->flush();

        return $this->json(['id' => $plato->getId()], 201);
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function update(int $id, Request $request, PlatoRepository $repo, CategoriaRepository $catRepo, EntityManagerInterface $em): JsonResponse
    {
        $plato = $repo->find($id);
        if (!$plato) {
            return $this->json(['error' => 'Plato no encontrado'], 404);
        }

        $data = $request->toArray();

        if (isset($data['nombre'])) {
            $plato->setNombre($data['nombre']);
        }
        if (isset($data['precio'])) {
            $plato->setPrecio((string)$data['precio']);
        }
        if (isset($data['descripcion'])) {
            $plato->setDescripcion($data['descripcion']);
        }
        if (isset($data['tipo'])) {
            $tipoEnum = TipoPlatoEnum::from($data['tipo']);
            $plato->setTipo($tipoEnum);

            // Actualizamos también la categoría según el tipo
            $idCat = match($tipoEnum) {
                TipoPlatoEnum::ENTRANTE => 1,
                TipoPlatoEnum::POSTRE => 3,
                TipoPlatoEnum::BEBIDA => 4,
                TipoPlatoEnum::GUARNICION => 1,
                default => 2 // Hamburguesas
            };
            $categoria = $catRepo->find($idCat);
            if ($categoria) {
                $plato->setCategoria($categoria);
            }
        }
        if (isset($data['disponibilidad'])) {
            $plato->setDisponibilidad(DisponibilidadPlatoEnum::from($data['disponibilidad']));
        }
        if (isset($data['activo'])) {
            $plato->setActivo((bool)$data['activo']);
        }

        $em->flush();

        return $this->json(['ok' => true, 'mensaje' => 'Plato actualizado']);
    }

    #[Route('/{id}/foto', methods: ['POST'])]
    public function subirFoto(Plato $plato, Request $request, EntityManagerInterface $em): JsonResponse
    {
        try {
            // Buscamos el campo 'foto' en lo que se ha subido
            $archivo = $request->files->get('foto');
            if (!$archivo) {
                return $this->json(['error' => 'No hay archivo en la petición'], 400);
            }

            // Verificamos si el archivo es válido (por si excede el tamaño máximo de PHP)
            if (!$archivo->isValid()) {
                return $this->json(['error' => 'El archivo no es válido: ' . $archivo->getErrorMessage()], 400);
            }

            $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $extension = $tipos[$archivo->getMimeType()] ?? null;
            if (!$extension || $archivo->getSize() > 5 * 1024 * 1024 || !@getimagesize($archivo->getPathname())) {
                return $this->json(['error' => 'Solo imágenes JPG, PNG o WebP de hasta 5 MB'], 400);
            }
            $rutaCarpeta = $this->getParameter('kernel.project_dir') . '/public/uploads';

            // Aseguramos que la carpeta existe y es escribible
            if (!is_dir($rutaCarpeta)) {
                if (!mkdir($rutaCarpeta, 0777, true) && !is_dir($rutaCarpeta)) {
                    return $this->json(['error' => 'No se pudo crear la carpeta de subida'], 500);
                }
            }

            if (!is_writable($rutaCarpeta)) {
                return $this->json(['error' => 'La carpeta de subida no tiene permisos de escritura'], 500);
            }

            // Si el plato ya tenía foto, borramos la vieja para no llenar el server de basura
            if ($plato->getImagenUrl()) {
                $vieja = $this->getParameter('kernel.project_dir') . '/public' . $plato->getImagenUrl();
                if (str_starts_with($plato->getImagenUrl(), '/uploads/') && basename($vieja) === substr($plato->getImagenUrl(), 9) && file_exists($vieja) && is_file($vieja)) {
                    @unlink($vieja); // Usamos @ por si falla por permisos, que no pare la ejecución
                }
            }

            // Generamos un nombre único y movemos el archivo
            // Extensión determinada por el contenido, no por el nombre del archivo.
            $nombreArchivo = uniqid('plato_', true) . '.' . $extension;
            $archivo->move($rutaCarpeta, $nombreArchivo);

            // Le ponemos la ruta nueva al plato y guardamos en la DB
            $plato->setImagenUrl('/uploads/' . $nombreArchivo);
            $em->flush();

            return $this->json(['ok' => true, 'foto_url' => $plato->getImagenUrl()]);
            
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Error interno al subir la foto'
            ], 500);
        }
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id, PlatoRepository $repo, EntityManagerInterface $em): JsonResponse
    {
        $plato = $repo->find($id);
        if (!$plato) {
            return $this->json(['error' => 'No encontrado'], 404);
        }

        if ($plato->getImagenUrl()) {
            $ruta = $this->getParameter('kernel.project_dir') . '/public' . $plato->getImagenUrl();
            if (str_starts_with($plato->getImagenUrl(), '/uploads/') && basename($ruta) === substr($plato->getImagenUrl(), 9) && is_file($ruta)) {
                unlink($ruta);
            }
        }

        $em->remove($plato);
        $em->flush();

        return $this->json(['ok' => true]);
    }
}


