<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Mail\MailManagerInterface;

/**
 * Service for handling email notifications.
 */
class MailHandler {

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected MailManagerInterface $mailManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs a MailHandler object.
   *
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(MailManagerInterface $mail_manager, ConfigFactoryInterface $config_factory) {
    $this->mailManager = $mail_manager;
    $this->configFactory = $config_factory;
  }

  /**
   * Sends registration confirmation emails.
   *
   * @param array $registration_data
   *   The registration data including full_name, email, event_name,
   *   event_date, category, college_name, department.
   */
  public function sendRegistrationEmails(array $registration_data): void {
    $module = 'event_registration';

    // Send confirmation to user.
    $this->mailManager->mail(
      $module,
      'registration_confirmation',
      $registration_data['email'],
      'en',
      $registration_data,
      NULL,
      TRUE
    );

    // Send admin notification if enabled.
    $config = $this->configFactory->get('event_registration.settings');
    if ($config->get('enable_admin_notification')) {
      $admin_email = $config->get('admin_email');
      if (!empty($admin_email)) {
        $this->mailManager->mail(
          $module,
          'admin_notification',
          $admin_email,
          'en',
          $registration_data,
          NULL,
          TRUE
        );
      }
    }
  }

}
