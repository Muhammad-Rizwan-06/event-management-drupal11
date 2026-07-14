<?php

namespace Drupal\event_management\Form;

use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\NodeInterface;

/**
 * Defines the Event Registration content entity.
 */
class EventRegistrationForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'event_registration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $node = Node::load($form_state->getValue('event_id'));
    $email = $form_state->getValue('email');
    $attendee_count = (int) $form_state->getValue('attendee_count');

    $storage = \Drupal::entityTypeManager()->getStorage('event_registration');

    /*
     * {@inheritdoc}
     */
    $existing = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('event_id', $node->id())
      ->condition('email', $email)
      ->execute();

    if (!empty($existing)) {
      $form_state->setErrorByName('email', $this->t('This email has already registered for this event.'));
      return;
    }

    // Check capacity, if set.
    $capacity = $node->get('field_capacity')->value;
    if (!empty($capacity)) {
      $existing_ids = $storage->getQuery()
        ->accessCheck(FALSE)
        ->condition('event_id', $node->id())
        ->execute();

      $registrations = $storage->loadMultiple($existing_ids);
      $total_attendees = 0;
      foreach ($registrations as $registration) {
        $total_attendees += (int) $registration->get('attendee_count')->value;
      }

      if (($total_attendees + $attendee_count) > $capacity) {
        $remaining = max(0, $capacity - $total_attendees);
        $form_state->setErrorByName('attendee_count', $this->t('Only @remaining spot(s) remaining for this event.', ['@remaining' => $remaining]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL) {

    if (!$node->get('field_registration_enabled')->value) {
      $form['message'] = [
        '#markup' => $this->t('Registration is not open for this event.'),
      ];
      return $form;
    }

    // Event must not be in the past.
    $event_date = $node->get('field_event_date')->value;
    if ($event_date && strtotime($event_date) < time()) {
      $form['message'] = [
        '#markup' => $this->t('This event has already taken place. Registration is closed.'),
      ];
      return $form;
    }

    // Event must be in the "approved" or "published" moderation state.
    $moderation_state = $node->get('moderation_state')->value;
    if (!in_array($moderation_state, ['approved', 'published'])) {
      $form['message'] = [
        '#markup' => $this->t('This event is not yet open for registration.'),
      ];
      return $form;
    }

    $form['event_id'] = [
      '#type' => 'value',
      '#value' => $node->id(),
    ];

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email'),
      '#required' => TRUE,
    ];

    $form['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Phone'),
    ];

    $form['attendee_count'] = [
      '#type' => 'number',
      '#title' => $this->t('Number of Attendees'),
      '#default_value' => 1,
      '#min' => 1,
      '#required' => TRUE,
    ];

    $form['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message (optional)'),
    ];

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $node = Node::load($form_state->getValue('event_id'));

    $registration = \Drupal::entityTypeManager()
      ->getStorage('event_registration')
      ->create([
        'event_id' => $form_state->getValue('event_id'),
        'name' => $form_state->getValue('name'),
        'email' => $form_state->getValue('email'),
        'phone' => $form_state->getValue('phone'),
        'attendee_count' => $form_state->getValue('attendee_count'),
        'message' => $form_state->getValue('message'),
        'uid' => \Drupal::currentUser()->id(),
      ]);
    $registration->save();

    \Drupal::service('event_management.notification_manager')->sendRegistrationConfirmation(
    $form_state->getValue('email'),
    [
      'name' => $form_state->getValue('name'),
      'event_title' => $node->getTitle(),
      'event_date' => $node->get('field_event_date')->value,
      'attendee_count' => $form_state->getValue('attendee_count'),
    ]
    );

    $this->messenger()->addStatus($this->t('Thank you! Your registration has been submitted.'));

    $admin_email = \Drupal::config('event_management.settings')->get('notification_email')
    ?: \Drupal::config('system.site')->get('mail');
    \Drupal::service('event_management.notification_manager')->sendRegistrationNotification(
    $admin_email,
    [
      'event_title' => $node->getTitle(),
      'name' => $form_state->getValue('name'),
      'email' => $form_state->getValue('email'),
      'attendee_count' => $form_state->getValue('attendee_count'),
      'link' => Url::fromRoute('view.event_registrations.page_1')->setAbsolute()->toString(),
    ]
    );
  }

}
