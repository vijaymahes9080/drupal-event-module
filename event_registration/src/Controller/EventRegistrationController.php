<?php

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\event_registration\Service\EventManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for event registration admin actions.
 */
class EventRegistrationController extends ControllerBase {

  /**
   * The event manager service.
   *
   * @var \Drupal\event_registration\Service\EventManager
   */
  protected EventManager $eventManager;

  /**
   * Constructs an EventRegistrationController.
   *
   * @param \Drupal\event_registration\Service\EventManager $event_manager
   *   The event manager service.
   */
  public function __construct(EventManager $event_manager) {
    $this->eventManager = $event_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.event_manager')
    );
  }

  /**
   * Exports all registrations as a CSV file.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The CSV file response.
   */
  public function exportCsv(): Response {
    $registrations = $this->eventManager->getAllRegistrationsForExport();

    $csv_data = [];
    // Header row.
    $csv_data[] = [
      'ID',
      'Full Name',
      'Email',
      'College Name',
      'Department',
      'Category',
      'Event Date',
      'Event Name',
      'Submission Date',
    ];

    foreach ($registrations as $registration) {
      $csv_data[] = [
        $registration->id,
        $registration->full_name,
        $registration->email,
        $registration->college_name,
        $registration->department,
        $registration->category,
        $registration->event_date,
        $registration->event_name,
        date('Y-m-d H:i:s', $registration->created),
      ];
    }

    // Build CSV string.
    $output = fopen('php://temp', 'r+');
    foreach ($csv_data as $row) {
      fputcsv($output, $row);
    }
    rewind($output);
    $csv_content = stream_get_contents($output);
    fclose($output);

    $response = new Response($csv_content);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="event_registrations_' . date('Y-m-d_H-i-s') . '.csv"');

    return $response;
  }

}
