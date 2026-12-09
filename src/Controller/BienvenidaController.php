<?php

namespace App\Controller;

use App\Entity\ModuloPer;
use App\Entity\Privilegio;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Exception\RouteNotFoundException;


class BienvenidaController extends BaseController
{
    /** Módulos que se muestran como acceso rápido (nombre de módulo), en orden. */
    private const MODULOS_PRINCIPALES = [
        'panel_agendador',
        'panel_abogado',
        'contrato',
        'ticket',
        'soporte',
        'cobranza',
        'pago',
    ];

    #[Route(path: '/bienvenida', name: 'bienvenida')]
    public function index(MenuRepository $menuRepository, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_REMEMBERED');
        $user = $this->getUser();

        return $this->render('bienvenida/index.html.twig', [
            'controller_name' => 'BienvenidaController',
            'accesos' => $this->accesosRapidos($user, $menuRepository, $em),
        ]);
    }

    /**
     * Accesos rápidos = opciones del menú del usuario cuyo módulo tiene algún
     * privilegio (view/edit/create/full), igual que PrincipalVoter pero resuelto
     * con 2 consultas en total en vez de varias por módulo.
     */
    private function accesosRapidos($user, MenuRepository $menuRepository, EntityManagerInterface $em): array
    {
        $menuCabezera = $user->getUsuarioTipo() ? $user->getUsuarioTipo()->getMenuCabezera() : null;
        if (!$menuCabezera) {
            return [];
        }
        $empresa = $user->getEmpresaActual();

        // ModuloPer (por módulo) de la empresa: id y nombre personalizado
        $moduloPers = [];
        foreach ($em->getRepository(ModuloPer::class)->findBy(['empresa' => $empresa]) as $mp) {
            $moduloPers[$mp->getModulo()->getId()] = $mp;
        }

        // ModuloPer donde el usuario tiene algún privilegio
        $conPrivilegio = array_flip(array_column(
            $em->createQueryBuilder()
                ->select('IDENTITY(p.moduloPer) AS id')
                ->from(Privilegio::class, 'p')
                ->join('p.accion', 'ac')
                ->andWhere('p.usuario = :u')
                ->andWhere('ac.empresa = :e')
                ->andWhere("ac.accion IN ('view','edit','create','full')")
                ->setParameter('u', $user->getId())
                ->setParameter('e', $empresa)
                ->getQuery()
                ->getArrayResult(),
            'id'
        ));

        $criterio = ['dependeDe' => null, 'menuCabezera' => $menuCabezera->getId()];
        if ($user->getId() != 1) {
            $criterio['empresa'] = $empresa;
        }

        $accesos = [];
        $vistos = [];
        $agregar = function ($menu, ?string $padre) use (&$accesos, &$vistos, $moduloPers, $conPrivilegio) {
            $modulo = $menu->getModulo();
            if (!$modulo || $modulo->getNombre() === 'bienvenida' || !$modulo->getRuta()) {
                return;
            }
            $mp = $moduloPers[$modulo->getId()] ?? null;
            if (!$mp || !isset($conPrivilegio[$mp->getId()]) || isset($vistos[$modulo->getId()])) {
                return;
            }
            try {
                $url = $this->generateUrl($modulo->getRuta());
            } catch (RouteNotFoundException $e) {
                return; // módulo en BD aún no desplegado
            }
            $vistos[$modulo->getId()] = true;
            $accesos[] = [
                'url' => $url,
                'icono' => $menu->getIcono() ?: 'fas fa-circle',
                'titulo' => $mp->getNombre() ?: $menu->getNombre(),
                'desc' => null,
                'modulo' => $modulo->getNombre(),
            ];
        };

        foreach ($menuRepository->findBy($criterio, ['orden' => 'ASC']) as $menu) {
            $agregar($menu, null);
            foreach ($menuRepository->findBy(['dependeDe' => $menu->getId(), 'menuCabezera' => $menuCabezera->getId()], ['orden' => 'ASC']) as $sub) {
                $agregar($sub, $menu->getNombre());
            }
        }

        // Solo los módulos principales, en este orden
        $orden = array_flip(self::MODULOS_PRINCIPALES);
        $accesos = array_values(array_filter($accesos, fn($a) => isset($orden[$a['modulo']])));
        usort($accesos, fn($a, $b) => $orden[$a['modulo']] <=> $orden[$b['modulo']]);

        return $accesos;
    }
}
