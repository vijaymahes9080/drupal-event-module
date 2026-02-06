<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Database\Connection;

/**
 * Service for managing event configuration and registrations.
 */
class EventManager {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * Constructs an EventManager object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Saves an event configuration.
   *
   * @param array $data
   *   The event configuration data.
   *
   * @return int
   *   The ID of the inserted record.
   */
  public function saveEventConfig(array $data): int {
    return $this->database->insert('event_config')
      ->fields([
        'registration_start_date' => $data['registration_start_date'],
        'registration_end_date' => $data['registration_end_date'],
        'event_date' => $data['event_date'],
        'event_name' => $data['event_name'],
        'category' => $data['category'],
      ])
      ->execute();
  }

  /**
   * Gets all event configurations.
   *
   * @return array
   *   An array of event configuration records.
   */
  public function getAllEventConfigs(): array {
    return $this->database->select('event_config', 'ec')
      ->fields('ec')
      ->orderBy('event_date', 'ASC')
      ->execute()
      ->fetchAll();
  }

  /**
   * Gets active categories (where registration is open).
   *
   * @return array
   *   An associative array of category => category.
   */
  public function getActiveCategories(): array {
    $today = date('Y-m-d');
    $results = $this->database->select('event_config', 'ec')
      ->fields('ec', ['category'])
      ->condition('registration_start_date', $today, '<=')
      ->condition('registration_end_date', $today, '>=')
      ->distinct()
      ->execute()
      ->fetchCol();

    $categories = [];
    foreach ($results as $category) {
      $categories[$category] = $category;
    }
    return $categories;
  }

  /**
   * Gets event dates for a given category (active registrations only).
   *
   * @param string $category
   *   The event category.
   *
   * @return array
   *   An associative array of event_date => event_date.
   */
  public function getEventDatesByCategory(string $category): array {
    $today = date('Y-m-d');
    $results = $this->database->select('event_config', 'ec')
      ->fields('ec', ['event_date'])
      ->condition('category', $category)
      ->condition('registration_start_date', $today, '<=')
      ->condition('registration_end_date', $today, '>=')
      ->distinct()
      ->execute()
      ->fetchCol();

    $dates = [];
    foreach ($results as $date) {
      $dates[$date] = $date;
    }
    return $dates;
  }

  /**
   * Gets event names for a given category and date (active registrations only).
   *
   * @param string $category
   *   The event category.
   * @param string $event_date
   *   The event date.
   *
   * @return array
   *   An associative array of event_id => event_name.
   */
  public function getEventNamesByCategoryAndDate(string $category, string $event_date): array {
    $today = date('Y-m-d');
    $results = $this->database->select('event_config', 'ec')
      ->fields('ec', ['id', 'event_name'])
      ->condition('category', $category)
      ->condition('event_date', $event_date)
      ->condition('registration_start_date', $today, '<=')
      ->condition('registration_end_date', $today, '>=')
      ->execute()
      ->fetchAllKeyed();

    return $results;
  }

  /**
   * Gets an event config by ID.
   *
   * @param int $id
   *   The event config ID.
   *
   * @return object|null
   *   The event config record or NULL.
   */
  public function getEventConfigById(int $id): ?object {
    return $this->database->select('event_config', 'ec')
      ->fields('ec')
      ->condition('id', $id)
      ->execute()
      ->fetchObject() ?: NULL;
  }

  /**
   * Checks if a registration already exists for given email and event date.
   *
   * @param string $email
   *   The email address.
   * @param string $event_date
   *   The event date.
   *
   * @return bool
   *   TRUE if a duplicate exists.
   */
  public function isDuplicateRegistration(string $email, string $event_date): bool {
    $count = $this->database->select('event_registrations', 'er')
      ->condition('email', $email)
      ->condition('event_date', $event_date)
      ->countQuery()
      ->execute()
      ->fetchField();

    return (int) $count > 0;
  }

  /**
   * Saves an event registration.
   *
   * @param array $data
   *   The registration data.
   *
   * @return int
   *   The ID of the inserted registration.
   */
  public function saveRegistration(array $data): int {
    return $this->database->insert('event_registrations')
      ->fields([
        'full_name' => $data['full_name'],
        'email' => $data['email'],
        'college_name' => $data['college_name'],
        'department' => $data['department'],
        'category' => $data['category'],
        'event_date' => $data['event_date'],
        'event_id' => $data['event_id'],
        'created' => \Drupal::time()->getRequestTime(),
      ])
      ->execute();
  }

  /**
   * Gets all unique event dates from registrations.
   *
   * @return array
   *   An associative array of event_date => event_date.
   */
  public function getRegistrationEventDates(): array {
    $results = $this->database->select('event_registrations', 'er')
      ->fields('er', ['event_date'])
      ->distinct()
      ->orderBy('event_date', 'ASC')
      ->execute()
      ->fetchCol();

    $dates = [];
    foreach ($results as $date) {
      $dates[$date] = $date;
    }
    return $dates;
  }

  /**
   * Gets event names for a given date from registrations.
   *
   * @param string $event_date
   *   The event date.
   *
   * @return array
   *   An associative array of event_id => event_name.
   */
  public function getRegistrationEventNamesByDate(string $event_date): array {
    $query = $this->database->select('event_registrations', 'er');
    $query->join('event_config', 'ec', 'er.event_id = ec.id');
    $query->fields('ec', ['id', 'event_name']);
    $query->condition('er.event_date', $event_date);
    $query->distinct();
    return $query->execute()->fetchAllKeyed();
  }

  /**
   * Gets the count of participants for a given date and event.
   *
   * @param string $event_date
   *   The event date.
   * @param int $event_id
   *   The event ID.
   *
   * @return int
   *   The count of participants.
   */
  public function getParticipantCount(string $event_date, int $event_id): int {
    return (int) $this->database->select('event_registrations', 'er')
      ->condition('event_date', $event_date)
      ->condition('event_id', $event_id)
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Gets registrations filtered by date and event.
   *
   * @param string|null $event_date
   *   The event date filter.
   * @param int|null $event_id
   *   The event ID filter.
   *
   * @return array
   *   An array of registration records.
   */
  public function getFilteredRegistrations(?string $event_date = NULL, ?int $event_id = NULL): array {
    $query = $this->database->select('event_registrations', 'er');
    $query->join('event_config', 'ec', 'er.event_id = ec.id');
    $query->fields('er', [
      'id', 'full_name', 'email', 'college_name', 'department',
      'category', 'event_date', 'created',
    ]);
    $query->addField('ec', 'event_name');

    if ($event_date) {
      $query->condition('er.event_date', $event_date);
    }
    if ($event_id) {
      $query->condition('er.event_id', $event_id);
    }

    $query->orderBy('er.created', 'DESC');
    return $query->execute()->fetchAll();
  }

  /**
   * Gets all registrations for CSV export.
   *
   * @return array
   *   An array of all registration records with event names.
   */
  public function getAllRegistrationsForExport(): array {
    $query = $this->database->select('event_registrations', 'er');
    $query->join('event_config', 'ec', 'er.event_id = ec.id');
    $query->fields('er', [
      'id', 'full_name', 'email', 'college_name', 'department',
      'category', 'event_date', 'created',
    ]);
    $query->addField('ec', 'event_name');
    $query->orderBy('er.created', 'DESC');
    return $query->execute()->fetchAll();
  }

  /**
   * Checks if any active event registration is open.
   *
   * @return bool
   *   TRUE if registration is open.
   */
  public function isRegistrationOpen(): bool {
    $today = date('Y-m-d');
    $count = $this->database->select('event_config', 'ec')
      ->condition('registration_start_date', $today, '<=')
      ->condition('registration_end_date', $today, '>=')
      ->countQuery()
      ->execute()
      ->fetchField();

    return (int) $count > 0;
  }

}
