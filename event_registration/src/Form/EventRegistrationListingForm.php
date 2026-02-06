<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\event_registration\Service\EventManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Admin listing form for event registrations with AJAX filtering.
 */
class EventRegistrationListingForm extends FormBase {

  /**
   * The event manager service.
   *
   * @var \Drupal\event_registration\Service\EventManager
   */
  protected EventManager $eventManager;

  /**
   * Constructs an EventRegistrationListingForm.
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
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'event_registration_listing_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#prefix'] = '<div id="registration-listing-wrapper">';
    $form['#suffix'] = '</div>';

    // Export CSV link.
    $form['export_csv'] = [
      '#type' => 'link',
      '#title' => $this->t('Export as CSV'),
      '#url' => Url::fromRoute('event_registration.export_csv'),
      '#attributes' => [
        'class' => ['button', 'button--primary'],
      ],
    ];

    // Event Date dropdown.
    $event_dates = $this->eventManager->getRegistrationEventDates();
    $form['filter_event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#options' => ['' => $this->t('- Select Event Date -')] + $event_dates,
      '#ajax' => [
        'callback' => '::updateListingCallback',
        'wrapper' => 'registration-listing-wrapper',
        'event' => 'change',
      ],
    ];

    // Event Name dropdown (populated via AJAX based on date).
    $selected_date = $form_state->getValue('filter_event_date', '');
    $event_names = [];
    if (!empty($selected_date)) {
      $event_names = $this->eventManager->getRegistrationEventNamesByDate($selected_date);
    }

    $form['filter_event_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#options' => ['' => $this->t('- Select Event Name -')] + $event_names,
      '#ajax' => [
        'callback' => '::updateListingCallback',
        'wrapper' => 'registration-listing-wrapper',
        'event' => 'change',
      ],
      '#validated' => TRUE,
    ];

    // Display participant count.
    $selected_event_id = $form_state->getValue('filter_event_name', '');
    if (!empty($selected_date) && !empty($selected_event_id)) {
      $count = $this->eventManager->getParticipantCount($selected_date, (int) $selected_event_id);
      $form['participant_count'] = [
        '#markup' => '<p><strong>' . $this->t('Total Participants: @count', ['@count' => $count]) . '</strong></p>',
      ];
    }

    // Build the registrations table.
    $registrations = $this->eventManager->getFilteredRegistrations(
      !empty($selected_date) ? $selected_date : NULL,
      !empty($selected_event_id) ? (int) $selected_event_id : NULL
    );

    $header = [
      $this->t('Name'),
      $this->t('Email'),
      $this->t('Event Date'),
      $this->t('College Name'),
      $this->t('Department'),
      $this->t('Submission Date'),
    ];

    $rows = [];
    foreach ($registrations as $registration) {
      $rows[] = [
        $registration->full_name,
        $registration->email,
        $registration->event_date,
        $registration->college_name,
        $registration->department,
        date('Y-m-d H:i:s', $registration->created),
      ];
    }

    $form['registrations_table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No registrations found.'),
    ];

    return $form;
  }

  /**
   * AJAX callback to update the listing.
   */
  public function updateListingCallback(array &$form, FormStateInterface $form_state): array {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // No submit action needed for this listing form.
  }

}
