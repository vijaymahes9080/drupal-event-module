<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for configuring events.
 */
class EventConfigForm extends FormBase {

  /**
   * The event manager service.
   *
   * @var \Drupal\event_registration\Service\EventManager
   */
  protected EventManager $eventManager;

  /**
   * Constructs an EventConfigForm.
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
    return 'event_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['registration_start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Registration Start Date'),
      '#required' => TRUE,
    ];

    $form['registration_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Registration End Date'),
      '#required' => TRUE,
    ];

    $form['event_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
    ];

    $form['event_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category of the Event'),
      '#required' => TRUE,
      '#options' => [
        '' => $this->t('- Select -'),
        'Online Workshop' => $this->t('Online Workshop'),
        'Hackathon' => $this->t('Hackathon'),
        'Conference' => $this->t('Conference'),
        'One-day Workshop' => $this->t('One-day Workshop'),
      ],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Event Configuration'),
    ];

    // Display existing configurations.
    $configs = $this->eventManager->getAllEventConfigs();
    if (!empty($configs)) {
      $header = [
        $this->t('ID'),
        $this->t('Start Date'),
        $this->t('End Date'),
        $this->t('Event Date'),
        $this->t('Event Name'),
        $this->t('Category'),
      ];

      $rows = [];
      foreach ($configs as $config) {
        $rows[] = [
          $config->id,
          $config->registration_start_date,
          $config->registration_end_date,
          $config->event_date,
          $config->event_name,
          $config->category,
        ];
      }

      $form['existing_configs'] = [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#caption' => $this->t('Existing Event Configurations'),
        '#empty' => $this->t('No event configurations found.'),
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $start_date = $form_state->getValue('registration_start_date');
    $end_date = $form_state->getValue('registration_end_date');

    if ($start_date && $end_date && $start_date > $end_date) {
      $form_state->setErrorByName('registration_end_date', $this->t('End date must be on or after the start date.'));
    }

    // Validate event name for special characters.
    $event_name = $form_state->getValue('event_name');
    if ($event_name && preg_match('/[^a-zA-Z0-9\s\-]/', $event_name)) {
      $form_state->setErrorByName('event_name', $this->t('Event name must not contain special characters. Only letters, numbers, spaces, and hyphens are allowed.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $data = [
      'registration_start_date' => $form_state->getValue('registration_start_date'),
      'registration_end_date' => $form_state->getValue('registration_end_date'),
      'event_date' => $form_state->getValue('event_date'),
      'event_name' => $form_state->getValue('event_name'),
      'category' => $form_state->getValue('category'),
    ];

    $this->eventManager->saveEventConfig($data);
    $this->messenger()->addStatus($this->t('Event configuration has been saved successfully.'));
  }

}
