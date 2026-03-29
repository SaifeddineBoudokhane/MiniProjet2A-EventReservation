<?php
namespace App\Controller;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class EventController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->redirectToRoute('app_events');
    }

    #[Route('/events', name: 'app_events')]
    public function index(EventRepository $eventRepository): Response
    {
        $events = $eventRepository->findBy([], ['date' => 'ASC']);
        $now = new \DateTime();

        $upcoming = array_filter($events, static fn($event) => $event->getDate() === null || $event->getDate() >= $now);
        $past = array_filter($events, static fn($event) => $event->getDate() && $event->getDate() < $now);

        return $this->render('events/index.html.twig', [
            'upcomingEvents' => $upcoming,
            'pastEvents' => $past,
        ]);
    }

    #[Route('/events/{id}', name: 'app_event_show', methods: ['GET', 'POST'])]
    public function show(Request $request, EventRepository $eventRepository, int $id): Response
    {
        $event = $eventRepository->find($id);
        if (!$event) {
            throw $this->createNotFoundException('Event not found');
        }

        $reservation = new Reservation();
        $reservation->setEvent($event);

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($event->getDate() && $event->getDate() < new \DateTime()) {
                $this->addFlash('danger', 'This event has already passed.');
                return $this->redirectToRoute('app_event_show', ['id' => $event->getId()]);
            }

            if ($event->getSeats() <= 0) {
                $this->addFlash('danger', 'No seats available for this event.');
                return $this->redirectToRoute('app_event_show', ['id' => $event->getId()]);
            }

            $event->setSeats($event->getSeats() - 1);
            $this->entityManager->persist($reservation);
            $this->entityManager->flush();

            $this->addFlash('success', 'Reservation confirmed! See you there.');
            return $this->redirectToRoute('app_event_show', ['id' => $event->getId()]);
        }

        return $this->render('events/show.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }
}
