<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventManager;
use Drupal\event_registration\Service\MailHandler;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for event registration.
 */
class EventRegistrationForm extends FormBase {

  /**
   * The event manager service.
   *
   * @var \Drupal\event_registration\Service\EventManager
   */
  protected EventManager $eventManager;

  /**
   * The mail handler service.
   *
   * @var \Drupal\event_registration\Service\MailHandler
   */
  protected MailHandler $mailHandler;

  /**
   * Constructs an EventRegistrationForm.
   *
   * @param \Drupal\event_registration\Service\EventManager $event_manager
   *   The event manager service.
   * @param \Drupal\event_registration\Service\MailHandler $mail_handler
   *   The mail handler service.
   */
  public function __construct(EventManager $event_manager, MailHandler $mail_handler) {
    $this->eventManager = $event_manager;
    $this->mailHandler = $mail_handler;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('event_registration.event_manager'),
      $container->get('event_registration.mail_handler')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'event_registration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    // Check if registration is open.
    if (!$this->eventManager->isRegistrationOpen()) {
      $form['closed_message'] = [
        '#markup' => '<p>' . $this->t('Event registration is currently closed. Please check back later.') . '</p>',
      ];
      return $form;
    }

    $form['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['college_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('College Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['department'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category of the Event'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Category -')] + $this->eventManager->getActiveCategories(),
      '#ajax' => [
        'callback' => '::updateEventDateOptions',
        'wrapper' => 'event-date-wrapper',
        'event' => 'change',
      ],
    ];

    $category = $form_state->getValue('category', '');
    $event_dates = [];
    if (!empty($category)) {
      $event_dates = $this->eventManager->getEventDatesByCategory($category);
    }

    $form['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Event Date -')] + $event_dates,
      '#prefix' => '<div id="event-date-wrapper">',
      '#suffix' => '</div>',
      '#validated' => TRUE,
      '#ajax' => [
        'callback' => '::updateEventNameOptions',
        'wrapper' => 'event-name-wrapper',
        'event' => 'change',
      ],
    ];

    $event_date = $form_state->getValue('event_date', '');
    $event_names = [];
    if (!empty($category) && !empty($event_date)) {
      $event_names = $this->eventManager->getEventNamesByCategoryAndDate($category, $event_date);
    }

    $form['event_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Event Name -')] + $event_names,
      '#prefix' => '<div id="event-name-wrapper">',
      '#suffix' => '</div>',
      '#validated' => TRUE,
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
    ];

    return $form;
  }

  /**
   * AJAX callback to update event date options.
   */
  public function updateEventDateOptions(array &$form, FormStateInterface $form_state): array {
    // Reset event name when category changes.
    $form['event_id']['#value'] = '';
    return $form['event_date'];
  }

  /**
   * AJAX callback to update event name options.
   */
  public function updateEventNameOptions(array &$form, FormStateInterface $form_state): array {
    return $form['event_id'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    // Validate email format.
    $email = $form_state->getValue('email');
    if ($email && !\Drupal::service('email.validator')->isValid($email)) {
      $form_state->setErrorByName('email', $this->t('Please enter a valid email address.'));
    }

    // Validate text fields for special characters.
    $text_fields = ['full_name', 'college_name', 'department'];
    foreach ($text_fields as $field) {
      $value = $form_state->getValue($field);
      if ($value && preg_match('/[^a-zA-Z0-9\s\-\.]/', $value)) {
        $form_state->setErrorByName($field, $this->t('The @field field must not contain special characters. Only letters, numbers, spaces, hyphens, and periods are allowed.', [
          '@field' => str_replace('_', ' ', $field),
        ]));
      }
    }

    // Check for duplicate registration (email + event_date).
    $event_date = $form_state->getValue('event_date');
    if ($email && $event_date) {
      if ($this->eventManager->isDuplicateRegistration($email, $event_date)) {
        $form_state->setErrorByName('email', $this->t('You have already registered for an event on this date with this email address.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $event_id = (int) $form_state->getValue('event_id');
    $event_config = $this->eventManager->getEventConfigById($event_id);

    $data = [
      'full_name' => $form_state->getValue('full_name'),
      'email' => $form_state->getValue('email'),
      'college_name' => $form_state->getValue('college_name'),
      'department' => $form_state->getValue('department'),
      'category' => $form_state->getValue('category'),
      'event_date' => $form_state->getValue('event_date'),
      'event_id' => $event_id,
    ];

    $this->eventManager->saveRegistration($data);

    // Prepare email data.
    $email_data = $data;
    $email_data['event_name'] = $event_config ? $event_config->event_name : '';

    // Send emails.
    $this->mailHandler->sendRegistrationEmails($email_data);

    $this->messenger()->addStatus($this->t('Thank you, @name! Your registration for @event on @date has been submitted successfully.', [
      '@name' => $data['full_name'],
      '@event' => $email_data['event_name'],
      '@date' => $data['event_date'],
    ]));
  }

}
