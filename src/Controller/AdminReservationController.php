<?php
namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class AdminReservationController extends AbstractController
{
    public function __construct(
        private readonly ReservationRepository $reservationRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Route('/', name: 'admin_reservations_index', methods: ['GET'])]
    public function index(): Response
    {
        $reservations = $this->reservationRepository->findBy([], ['createdAt' => 'DESC']);

        $grouped = [];
        foreach ($reservations as $reservation) {
            $event = $reservation->getEvent();
            $eventId = $event?->getId() ?? 0;
            $grouped[$eventId]['event'] = $event;
            $grouped[$eventId]['items'][] = $reservation;
        }

        // Add counts for convenience
        foreach ($grouped as &$group) {
            $group['count'] = isset($group['items']) ? count($group['items']) : 0;
            $group['seatsLeft'] = $group['event']?->getSeats();
        }
        unset($group);

        return $this->render('admin/reservations/index.html.twig', [
            'groups' => $grouped,
        ]);
    }

    #[Route('/{id}', name: 'admin_reservations_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('admin/reservations/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}', name: 'admin_reservations_delete', methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation): Response
    {
        if ($this->isCsrfTokenValid('delete_reservation_'.$reservation->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($reservation);
            $this->entityManager->flush();
            $this->addFlash('success', 'Reservation deleted.');
        }

        return $this->redirectToRoute('admin_reservations_index');
    }
}
